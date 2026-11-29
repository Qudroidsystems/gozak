<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PriceAdjustment;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\CategoryTreeService;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Products › Bulk price update.
 *
 * Change the selling price, sale price or cost price of many products at once:
 * all products, a category (with its sub-categories), a brand, or products
 * ticked in the products table. Up/down by a percentage or a naira amount, or
 * set an exact price, with optional rounding. Product options (size, colour …)
 * that have their own price are changed the same way.
 *
 * Always previewed first; every change is recorded and can be undone.
 */
class PriceAdjustmentController extends Controller
{
    private const FIELDS = [
        'price'      => 'Selling price',
        'sale_price' => 'Sale (discount) price',
        'cost_price' => 'Cost price',
    ];

    private const METHODS = [
        'percent_up'   => 'Increase by %',
        'percent_down' => 'Decrease by %',
        'amount_up'    => 'Increase by amount (₦)',
        'amount_down'  => 'Decrease by amount (₦)',
        'set'          => 'Set to exact price (₦)',
    ];

    /** Largest value the price columns hold (decimal 8,2 in the original migrations). */
    private const MAX_PRICE = 999999.99;

    public function __construct()
    {
        $this->middleware('permission:Update product');
    }

    public function index()
    {
        return view('products.bulk-prices', [
            'pagetitle'  => 'Bulk price update',
            'categories' => Category::whereNull('parent_id')->with('children')->orderBy('name')->get(),
            'brands'     => Brand::orderBy('name')->get(['id', 'name']),
            'fields'     => self::FIELDS,
            'methods'    => self::METHODS,
            'history'    => $this->history(),
        ]);
    }

    private function history()
    {
        try {
            return PriceAdjustment::with('user:id,first_name,last_name', 'undoneBy:id,first_name,last_name')
                ->latest()->limit(20)
                ->get(['id', 'user_id', 'description', 'products_changed', 'variations_changed', 'undone_at', 'undone_by', 'created_at']);
        } catch (\Illuminate\Database\QueryException $e) {
            // `php artisan migrate` hasn't been run yet on this server
            return collect();
        }
    }

    /** POST — what would change (nothing is saved). */
    public function preview(Request $request)
    {
        $s = $this->settings($request);
        $result = $this->run($s, false);

        return response()->json([
            'success'            => true,
            'description'        => $this->describe($s),
            'products_matched'   => $result['products_matched'],
            'products_changed'   => $result['products_changed'],
            'variations_changed' => $result['variations_changed'],
            'sales_removed'      => $result['sales_removed'],
            'capped'             => $result['capped'],
            'sample'             => array_slice($result['sample'], 0, 50),
        ]);
    }

    /** POST — apply the change and record it. */
    public function apply(Request $request)
    {
        $s = $this->settings($request);

        try {
            $result = DB::transaction(fn () => $this->run($s, true));
        } catch (\Throwable $e) {
            Log::error('Bulk price update failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Nothing was changed: ' . $e->getMessage()], 500);
        }

        if ($result['products_changed'] === 0 && $result['variations_changed'] === 0) {
            return response()->json(['success' => false, 'message' => 'No prices needed changing with these settings.'], 422);
        }

        $log = PriceAdjustment::create([
            'user_id'            => Auth::id(),
            'settings'           => $s,
            'description'        => mb_substr($this->describe($s), 0, 500),
            'products_changed'   => $result['products_changed'],
            'variations_changed' => $result['variations_changed'],
            'changes'            => json_encode($result['changes']),
        ]);

        $this->forgetCaches();

        return response()->json([
            'success' => true,
            'id'      => $log->id,
            'message' => "Updated {$result['products_changed']} products"
                . ($result['variations_changed'] ? " and {$result['variations_changed']} options" : '')
                . '. You can undo this from the history below.',
        ]);
    }

    /**
     * POST — put the old prices back. A price edited by hand after the bulk
     * change is left alone (it no longer matches what the bulk change set).
     */
    public function undo(PriceAdjustment $adjustment)
    {
        if ($adjustment->undone_at) {
            return response()->json(['success' => false, 'message' => 'This change was already undone.'], 422);
        }

        $changes = json_decode($adjustment->changes, true) ?: [];
        $restored = 0;
        $skipped = 0;

        DB::transaction(function () use ($changes, &$restored, &$skipped, $adjustment) {
            foreach (array_chunk($changes, 500) as $chunk) {
                $pIds = collect($chunk)->where('t', 'p')->pluck('id');
                $vIds = collect($chunk)->where('t', 'v')->pluck('id');
                $products = $pIds->isNotEmpty() ? Product::whereIn('id', $pIds)->get()->keyBy('id') : collect();
                $variations = $vIds->isNotEmpty() ? ProductVariation::whereIn('id', $vIds)->get()->keyBy('id') : collect();

                foreach ($chunk as $c) {
                    $row = $c['t'] === 'p' ? $products->get($c['id']) : $variations->get($c['id']);
                    if (!$row) {
                        $skipped++;
                        continue;
                    }
                    $current = [];
                    foreach ($c['after'] as $f => $v) {
                        $current[$f] = $this->norm($row->{$f});
                    }
                    if ($current != array_map(fn ($v) => $this->norm($v), $c['after'])) {
                        $skipped++; // changed again since the bulk update
                        continue;
                    }
                    $this->write($c['t'], $c['id'], $c['before']);
                    $restored++;
                }
            }
            $adjustment->update(['undone_at' => now(), 'undone_by' => Auth::id()]);
        });

        $this->forgetCaches();

        return response()->json([
            'success' => true,
            'message' => "Restored {$restored} prices." . ($skipped ? " {$skipped} were left alone because they had been changed again since." : ''),
        ]);
    }

    // ── The work ──────────────────────────────────────────────────────────────

    private function settings(Request $request): array
    {
        $data = $request->validate([
            'scope'              => 'required|in:all,category,brand,selected',
            'category_id'        => 'required_if:scope,category|nullable|integer|exists:categories,id',
            'brand_id'           => 'required_if:scope,brand|nullable|integer|exists:brands,id',
            'ids'                => 'required_if:scope,selected|nullable|array|max:5000',
            'ids.*'              => 'integer',
            'field'              => 'required|in:' . implode(',', array_keys(self::FIELDS)),
            'method'             => 'required|in:' . implode(',', array_keys(self::METHODS)),
            'value'              => 'required|numeric|min:0|max:' . self::MAX_PRICE,
            'rounding'           => 'nullable|in:0,1,5,10,50,100,500,1000',
            'include_variations' => 'nullable|boolean',
            'keep_discount'      => 'nullable|boolean',
            'only_on_sale'       => 'nullable|boolean',
        ], [
            'category_id.required_if' => 'Choose a category.',
            'brand_id.required_if'    => 'Choose a brand.',
            'ids.required_if'         => 'Tick some products in the products table first.',
        ]);

        if (in_array($data['method'], ['percent_down'], true) && $data['value'] >= 100) {
            abort(response()->json(['success' => false, 'message' => 'A decrease must be less than 100%.'], 422));
        }
        if ($data['method'] === 'percent_up' && $data['value'] > 1000) {
            abort(response()->json(['success' => false, 'message' => 'An increase above 1000% looks like a mistake. Please check the number.'], 422));
        }

        return [
            'scope'              => $data['scope'],
            'category_id'        => $data['category_id'] ?? null,
            'brand_id'           => $data['brand_id'] ?? null,
            'ids'                => array_values(array_unique(array_map('intval', $data['ids'] ?? []))),
            'field'              => $data['field'],
            'method'             => $data['method'],
            'value'              => (float) $data['value'],
            'rounding'           => (int) ($data['rounding'] ?? 0),
            'include_variations' => $request->boolean('include_variations', true),
            'keep_discount'      => $request->boolean('keep_discount', true),
        ];
    }

    /**
     * Works out (and with $save, writes) the new prices.
     *
     * @return array{products_matched:int, products_changed:int, variations_changed:int, sales_removed:int, capped:int, sample:array, changes:array}
     */
    private function run(array $s, bool $save): array
    {
        $out = ['products_matched' => 0, 'products_changed' => 0, 'variations_changed' => 0, 'sales_removed' => 0, 'capped' => 0, 'sample' => [], 'changes' => []];

        $this->query($s)->select(['id', 'title', 'sku', 'price', 'sale_price', 'cost_price'])
            ->chunkById(500, function ($products) use ($s, $save, &$out) {
                $variations = $s['include_variations']
                    ? ProductVariation::whereIn('product_id', $products->pluck('id'))->get(['id', 'product_id', 'sku', 'attributes', 'price', 'sale_price', 'cost_price'])->groupBy('product_id')
                    : collect();

                foreach ($products as $p) {
                    $out['products_matched']++;
                    $r = $this->newValues($p, $s, $out, (float) $p->price);
                    if ($r) {
                        $out['products_changed']++;
                        $out['changes'][] = ['t' => 'p', 'id' => $p->id, 'before' => $r['before'], 'after' => $r['after']];
                        if (count($out['sample']) < 50) {
                            $out['sample'][] = $this->sampleRow($p->title, $p->sku, $r);
                        }
                        if ($save) $this->write('p', $p->id, $r['after']);
                    }

                    foreach ($variations->get($p->id, collect()) as $v) {
                        // Options without their own price use the product price, which was changed above.
                        if ($s['field'] === 'price' && !((float) $v->price > 0)) continue;
                        $r = $this->newValues($v, $s, $out, (float) $v->price > 0 ? (float) $v->price : (float) $p->price);
                        if (!$r) continue;
                        $out['variations_changed']++;
                        $out['changes'][] = ['t' => 'v', 'id' => $v->id, 'before' => $r['before'], 'after' => $r['after']];
                        if (count($out['sample']) < 50) {
                            $attrs = is_array($v->attributes) ? $v->attributes : (json_decode((string) $v->attributes, true) ?: []);
                            $out['sample'][] = $this->sampleRow($p->title . ($attrs ? ' (' . implode(', ', array_map('strval', $attrs)) . ')' : ''), $v->sku, $r);
                        }
                        if ($save) $this->write('v', $v->id, $r['after']);
                    }
                }
            });

        return $out;
    }

    /** Products in scope. */
    private function query(array $s)
    {
        $q = Product::query();
        if ($s['scope'] === 'category') {
            $ids = array_merge([(int) $s['category_id']], app(CategoryTreeService::class)->descendantIds((int) $s['category_id']));
            $q->where(fn ($w) => $w->whereIn('category_id', $ids)->orWhereHas('categories', fn ($c) => $c->whereIn('categories.id', $ids)));
        } elseif ($s['scope'] === 'brand') {
            $q->where('brand_id', $s['brand_id']);
        } elseif ($s['scope'] === 'selected') {
            $q->whereIn('id', $s['ids'] ?: [0]);
        }
        return $q;
    }

    /**
     * New price fields for one product or option, or null when nothing changes.
     * Returns ['before' => [...], 'after' => [...]] with only the fields that change.
     */
    private function newValues($row, array $s, array &$out, float $effectivePrice): ?array
    {
        // Options without their own price sell at the product price.
        $price = (float) $row->price > 0 ? (float) $row->price : $effectivePrice;
        $sale = (float) $row->sale_price > 0 ? (float) $row->sale_price : null;
        $cost = (float) $row->cost_price > 0 ? (float) $row->cost_price : null;
        $before = ['price' => $this->norm($row->price), 'sale_price' => $this->norm($row->sale_price), 'cost_price' => $this->norm($row->cost_price)];
        $after = $before;

        if ($s['field'] === 'price') {
            if (!($price > 0) && $s['method'] !== 'set') return null;
            $newPrice = $this->calc($price, $s, $out);
            $after['price'] = $newPrice;
            if ($sale !== null) {
                if ($s['keep_discount']) {
                    // Keep the same % discount
                    $newSale = $price > 0 ? $this->round($sale * ($newPrice / $price), $s['rounding']) : $sale;
                } else {
                    $newSale = $sale;
                }
                if ($newSale >= $newPrice) {
                    $newSale = null;
                    $out['sales_removed']++;
                }
                $after['sale_price'] = $newSale;
            }
        } elseif ($s['field'] === 'sale_price') {
            if ($s['method'] === 'set') {
                $newSale = $this->calc(0, $s, $out);
            } elseif ($sale === null) {
                // No sale price yet: a "decrease" creates one from the selling price
                if (!in_array($s['method'], ['percent_down', 'amount_down'], true) || !($price > 0)) return null;
                $newSale = $this->calc($price, $s, $out);
            } else {
                $newSale = $this->calc($sale, $s, $out);
            }
            if ($newSale <= 0 || $newSale >= $price) {
                if ($sale === null) return null;
                $newSale = null;
                $out['sales_removed']++;
            }
            $after['sale_price'] = $newSale;
        } else { // cost_price
            if ($cost === null && $s['method'] !== 'set') return null;
            $after['cost_price'] = $this->calc((float) $cost, $s, $out);
        }

        $after = array_map(fn ($v) => $this->norm($v), $after);
        $changed = array_keys(array_filter($after, fn ($v, $k) => $v !== $before[$k], ARRAY_FILTER_USE_BOTH));
        if (!$changed) return null;

        return [
            'before' => array_intersect_key($before, array_flip($changed)),
            'after'  => array_intersect_key($after, array_flip($changed)),
        ];
    }

    private function calc(float $old, array $s, array &$out): float
    {
        $v = $s['value'];
        $new = match ($s['method']) {
            'percent_up'   => $old * (1 + $v / 100),
            'percent_down' => $old * (1 - $v / 100),
            'amount_up'    => $old + $v,
            'amount_down'  => $old - $v,
            default        => $v,
        };
        $new = $this->round(max(0, $new), $s['rounding']);
        if ($new > self::MAX_PRICE) {
            $out['capped']++;
            $new = self::MAX_PRICE;
        }
        return $new;
    }

    private function round(float $n, int $step): float
    {
        return $step > 0 ? round($n / $step) * $step : round($n, 2);
    }

    /** Same representation for comparing DB values: null or a 2-decimal float. */
    private function norm($v): ?float
    {
        if ($v === null || $v === '' || (float) $v <= 0) return null;
        return round((float) $v, 2);
    }

    private function write(string $type, int $id, array $values): void
    {
        // The selling price column is NOT NULL on products: never write null there.
        if (array_key_exists('price', $values) && $values['price'] === null && $type === 'p') {
            $values['price'] = 0;
        }
        if ($type === 'p') {
            Product::whereKey($id)->update($values + ['updated_at' => now()]);
        } else {
            ProductVariation::whereKey($id)->update($values + ['updated_at' => now()]);
        }
    }

    private function sampleRow(string $title, ?string $sku, array $r): array
    {
        $fmt = fn ($v) => $v === null ? '—' : Money::fmt($v);
        $parts = [];
        foreach ($r['after'] as $f => $v) {
            $parts[] = [
                'field'  => self::FIELDS[$f] ?? $f,
                'before' => $fmt($r['before'][$f] ?? null),
                'after'  => $fmt($v),
            ];
        }
        return ['title' => $title, 'sku' => $sku, 'changes' => $parts];
    }

    private function describe(array $s): string
    {
        $v = $s['value'];
        $how = match ($s['method']) {
            'percent_up'   => '+' . rtrim(rtrim(number_format($v, 2), '0'), '.') . '%',
            'percent_down' => '−' . rtrim(rtrim(number_format($v, 2), '0'), '.') . '%',
            'amount_up'    => '+' . Money::fmt($v),
            'amount_down'  => '−' . Money::fmt($v),
            default        => 'set to ' . Money::fmt($v),
        };
        $scope = match ($s['scope']) {
            'category' => 'Category: ' . (Category::find($s['category_id'])->name ?? '#' . $s['category_id']) . ' (with sub-categories)',
            'brand'    => 'Brand: ' . (Brand::find($s['brand_id'])->name ?? '#' . $s['brand_id']),
            'selected' => count($s['ids']) . ' selected products',
            default    => 'All products',
        };
        $extra = [];
        if ($s['rounding']) $extra[] = 'rounded to ' . Money::fmt($s['rounding'], 0);
        if (!$s['include_variations']) $extra[] = 'options not changed';
        if ($s['field'] === 'price' && $s['keep_discount']) $extra[] = 'discounts kept';

        return self::FIELDS[$s['field']] . ' ' . $how . ' · ' . $scope . ($extra ? ' · ' . implode(', ', $extra) : '');
    }

    private function forgetCaches(): void
    {
        foreach (['store_home_v1'] as $key) {
            Cache::forget($key);
        }
    }
}
