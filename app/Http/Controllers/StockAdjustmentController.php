<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Stock;
use App\Models\StockAdjustment;
use App\Models\StockLocation;
use App\Models\StockMovement;
use App\Services\CategoryTreeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Products › Bulk stock update.
 *
 * Add stock to many products at once (or set them all to the same quantity):
 * all products, a category (with its sub-categories), a brand, or products
 * ticked in the products table, at one stock location.
 *
 * Stock is kept in the `stocks` ledger, so this writes one ledger entry per
 * product. Products with options (size, colour …) hold their stock per option,
 * so each option gets its own entry; stock without an option can't be bought.
 *
 * Always previewed first; every update is recorded and can be undone.
 */
class StockAdjustmentController extends Controller
{
    private const METHODS = [
        'add' => 'Add this many to each',
        'set' => 'Set each to exactly',
    ];

    private const MAX_QUANTITY = 100000;

    /** Same rule as everywhere else the ledger is totalled. */
    private const SIGNED_QTY = "CASE
        WHEN type IN ('in', 'adjustment', 'transfer_in', 'return') THEN quantity
        WHEN type IN ('out', 'damage', 'transfer') THEN -quantity
        ELSE 0 END";

    public function __construct()
    {
        $this->middleware('permission:Manage inventory|Update product');
    }

    public function index()
    {
        $locations = StockLocation::active()->orderByDesc('is_default')->orderBy('name')->get();

        return view('products.bulk-stock', [
            'pagetitle'  => 'Bulk stock update',
            'categories' => Category::whereNull('parent_id')->with('children')->orderBy('name')->get(),
            'brands'     => Brand::orderBy('name')->get(['id', 'name']),
            'locations'  => $locations,
            'methods'    => self::METHODS,
            'history'    => $this->history(),
        ]);
    }

    private function history()
    {
        try {
            return StockAdjustment::with('user:id,first_name,last_name')
                ->latest('id')->limit(20)
                ->get(['id', 'user_id', 'description', 'products_changed', 'variations_changed', 'units', 'undone_at', 'created_at']);
        } catch (\Illuminate\Database\QueryException $e) {
            // `php artisan migrate` hasn't been run yet on this server
            return collect();
        }
    }

    /** POST — what would change (nothing is saved). */
    public function preview(Request $request)
    {
        $s = $this->settings($request);
        $result = $this->run($s);

        return response()->json([
            'success'            => true,
            'token'              => (string) Str::uuid(), // lets apply() refuse a double click
            'description'        => $this->describe($s),
            'products_matched'   => $result['products_matched'],
            'products_changed'   => $result['products_changed'],
            'variations_changed' => $result['variations_changed'],
            'units_added'        => $result['units_added'],
            'units_removed'      => $result['units_removed'],
            'sample'             => $result['sample'],
        ]);
    }

    /** POST — apply the update and record it. */
    public function apply(Request $request)
    {
        $s = $this->settings($request);
        $token = $request->validate(['token' => 'required|uuid'])['token'];

        // Adding stock twice would be wrong, so each preview can be applied once.
        $lock = 'bulk_stock_applied:' . $token;
        if (!Cache::add($lock, 1, now()->addDay())) {
            return response()->json(['success' => false, 'message' => 'This update was already applied. Refresh the page to see it in the history.'], 409);
        }

        @set_time_limit(300);

        try {
            $result = DB::transaction(function () use ($s) {
                $log = StockAdjustment::create([
                    'user_id'           => Auth::id(),
                    'stock_location_id' => $s['location_id'],
                    'settings'          => $s,
                    'description'       => mb_substr($this->describe($s), 0, 500),
                    'changes'           => '[]',
                ]);
                $result = $this->run($s, $log);
                if (!$result['changes']) {
                    $log->delete();
                    return $result;
                }
                $log->update([
                    'products_changed'   => $result['products_changed'],
                    'variations_changed' => $result['variations_changed'],
                    'units'              => $result['units_added'] - $result['units_removed'],
                    'changes'            => json_encode($result['changes']),
                ]);
                return $result;
            });
        } catch (\Throwable $e) {
            Cache::forget($lock);
            Log::error('Bulk stock update failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Nothing was changed: ' . $e->getMessage()], 500);
        }

        if (!$result['changes']) {
            return response()->json(['success' => false, 'message' => 'No stock needed changing with these settings.'], 422);
        }

        $this->forgetCaches();

        return response()->json([
            'success' => true,
            'message' => 'Updated ' . number_format($result['products_changed']) . ' products'
                . ($result['variations_changed'] ? ' (' . number_format($result['variations_changed']) . ' options)' : '')
                . '. You can undo this from the history below.',
        ]);
    }

    /**
     * POST — reverse an update with new ledger entries. Sales and other stock
     * changes made since then are kept. Units already sold can't be taken back,
     * so a product never goes below zero because of an undo.
     */
    public function undo(StockAdjustment $adjustment)
    {
        @set_time_limit(300);

        try {
            $result = DB::transaction(function () use ($adjustment) {
                $log = StockAdjustment::whereKey($adjustment->id)->lockForUpdate()->first();
                if (!$log || $log->undone_at) return null;

                $location = StockLocation::withTrashed()->find($log->stock_location_id);
                if (!$location) {
                    throw new \RuntimeException('the stock location no longer exists.');
                }

                $done = $short = 0;
                foreach (array_chunk(json_decode($log->changes, true) ?: [], 500) as $chunk) {
                    $products = Product::whereIn('id', array_column($chunk, 'p'))->get(['id', 'cost_price'])->keyBy('id');
                    $options = ProductVariation::whereIn('id', array_filter(array_column($chunk, 'v')))->pluck('id')->flip();
                    $levels = $this->levels($products->keys()->all(), $location->id);

                    $entries = [];
                    foreach ($chunk as $c) {
                        $product = $products->get($c['p']);
                        if (!$product || ($c['v'] && !$options->has($c['v']))) {
                            continue; // deleted since
                        }
                        $now = $levels[$c['p']][(int) $c['v']] ?? 0;
                        $delta = -$c['q'];
                        if ($delta < 0 && $now + $delta < 0) {
                            $delta = -max(0, $now);
                            $short++;
                        }
                        $done++;
                        if ($delta !== 0) {
                            $entries[] = $this->entry('BSTKU', $log->id, $c['p'], $c['v'], $delta, $now, $product->cost_price);
                        }
                    }
                    $this->write($entries, $location->id, 'Undo bulk stock update', 'Undo of bulk stock update #' . $log->id);
                }
                $log->update(['undone_at' => now(), 'undone_by' => Auth::id()]);

                return ['done' => $done, 'short' => $short];
            });
        } catch (\Throwable $e) {
            Log::error('Bulk stock undo failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Nothing was undone: ' . $e->getMessage()], 500);
        }

        if ($result === null) {
            return response()->json(['success' => false, 'message' => 'This update was already undone.'], 422);
        }

        $this->forgetCaches();

        return response()->json([
            'success' => true,
            'message' => 'Undone for ' . number_format($result['done']) . ' stock lines.'
                . ($result['short'] ? ' ' . number_format($result['short']) . ' had already sold some of that stock, so they were set to 0.' : ''),
        ]);
    }

    // ── The work ──────────────────────────────────────────────────────────────

    private function settings(Request $request): array
    {
        $data = $request->validate([
            'scope'       => 'required|in:all,category,brand,selected',
            'category_id' => 'required_if:scope,category|nullable|integer|exists:categories,id',
            'brand_id'    => 'required_if:scope,brand|nullable|integer|exists:brands,id',
            'ids'         => 'required_if:scope,selected|nullable|array|max:5000',
            'ids.*'       => 'integer',
            'location_id' => 'required|integer|exists:stock_locations,id,deleted_at,NULL',
            'method'      => 'required|in:' . implode(',', array_keys(self::METHODS)),
            'quantity'    => 'required|integer|max:' . self::MAX_QUANTITY . '|min:' . ($request->input('method') === 'set' ? 0 : 1),
            'reason'      => 'nullable|string|max:200',
        ], [
            'category_id.required_if' => 'Choose a category.',
            'brand_id.required_if'    => 'Choose a brand.',
            'ids.required_if'         => 'Tick some products in the products table first.',
            'location_id.required'    => 'Choose a stock location.',
            'quantity.integer'        => 'The quantity must be a whole number.',
        ]);

        return [
            'scope'       => $data['scope'],
            'category_id' => $data['category_id'] ?? null,
            'brand_id'    => $data['brand_id'] ?? null,
            'ids'         => array_values(array_unique(array_map('intval', $data['ids'] ?? []))),
            'location_id' => (int) $data['location_id'],
            'method'      => $data['method'],
            'quantity'    => (int) $data['quantity'],
            'reason'      => trim((string) ($data['reason'] ?? '')) ?: 'Bulk stock update',
        ];
    }

    /**
     * Works out the new stock and, when $log is given, writes it.
     *
     * @return array{products_matched:int, products_changed:int, variations_changed:int, units_added:int, units_removed:int, sample:array, changes:array}
     */
    private function run(array $s, ?StockAdjustment $log = null): array
    {
        $out = ['products_matched' => 0, 'products_changed' => 0, 'variations_changed' => 0, 'units_added' => 0, 'units_removed' => 0, 'sample' => [], 'changes' => []];

        $this->query($s)->select(['id', 'title', 'sku', 'cost_price'])
            ->chunkById(500, function ($products) use ($s, $log, &$out) {
                $ids = $products->pluck('id')->all();
                $variations = ProductVariation::whereIn('product_id', $ids)->orderBy('id')->get(['id', 'product_id', 'sku', 'attributes'])->groupBy('product_id');
                $levels = $this->levels($ids, $s['location_id']);
                $entries = [];

                foreach ($products as $p) {
                    $out['products_matched']++;
                    $changed = false;

                    foreach ($variations->get($p->id) ?? [null] as $v) {
                        $now = $levels[$p->id][$v->id ?? 0] ?? 0;
                        $delta = $s['method'] === 'set' ? $s['quantity'] - $now : $s['quantity'];
                        if ($delta === 0) continue;

                        $changed = true;
                        if ($v) $out['variations_changed']++;
                        $out[$delta > 0 ? 'units_added' : 'units_removed'] += abs($delta);
                        $out['changes'][] = ['p' => $p->id, 'v' => $v?->id, 'q' => $delta];
                        if (count($out['sample']) < 50) {
                            $out['sample'][] = [
                                'title'  => $p->title . ($v ? ' (' . $this->optionLabel($v) . ')' : ''),
                                'sku'    => $v?->sku ?: $p->sku,
                                'before' => $now,
                                'after'  => $now + $delta,
                            ];
                        }
                        if ($log) {
                            $entries[] = $this->entry('BSTK', $log->id, $p->id, $v?->id, $delta, $now, $p->cost_price);
                        }
                    }
                    if ($changed) $out['products_changed']++;
                }

                if ($log) {
                    $this->write($entries, $s['location_id'], $s['reason'], 'Bulk stock update #' . $log->id);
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
     * Ledger stock at one location, in one query.
     *
     * @return array<int, array<int, int>> product id => [option id, or 0 for none => quantity]
     */
    private function levels(array $productIds, int $locationId): array
    {
        $levels = [];
        Stock::query()->toBase()
            ->whereIn('product_id', $productIds)
            ->where('stock_location_id', $locationId)
            ->groupBy('product_id', 'product_variant_id')
            ->selectRaw('product_id, product_variant_id, SUM(' . self::SIGNED_QTY . ') as qty')
            ->get()
            ->each(function ($r) use (&$levels) {
                $levels[$r->product_id][(int) $r->product_variant_id] = (int) $r->qty;
            });
        return $levels;
    }

    private function entry(string $prefix, int $logId, int $productId, ?int $variationId, int $delta, int $now, $cost): array
    {
        $cost = (float) $cost > 0 ? (float) $cost : null; // reports use the selling price when there is no cost
        return [
            'product_id'         => $productId,
            'product_variant_id' => $variationId,
            'type'               => $delta > 0 ? Stock::TYPE_IN : Stock::TYPE_OUT,
            'quantity'           => abs($delta),
            'previous_quantity'  => $now,
            'new_quantity'       => $now + $delta,
            'unit_cost'          => $cost,
            'total_cost'         => $cost !== null ? round($cost * abs($delta), 2) : null,
            // Unique, and ties every ledger line back to its bulk update
            'reference_number'   => "{$prefix}-{$logId}-" . ($variationId ? "V{$variationId}" : "P{$productId}"),
        ];
    }

    /**
     * Inserts ledger entries (and their movement records) in batches, then
     * refreshes products.stock. Batches skip StockObserver, which would run
     * several queries for every product.
     */
    private function write(array $entries, int $locationId, string $reason, string $notes): void
    {
        $now = now();
        $userId = Auth::id();

        foreach (array_chunk($entries, 500) as $chunk) {
            Stock::insert(array_map(fn ($e) => $e + [
                'stock_location_id' => $locationId,
                'user_id'           => $userId,
                'reference_type'    => Stock::REFERENCE_ADJUSTMENT,
                'adjustment_reason' => $reason,
                'notes'             => $notes,
                'transaction_date'  => $now,
                'created_at'        => $now,
                'updated_at'        => $now,
            ], $chunk));

            $stockIds = Stock::whereIn('reference_number', array_column($chunk, 'reference_number'))->pluck('id', 'reference_number');
            StockMovement::insert(array_map(fn ($e) => [
                'stock_id'          => $stockIds[$e['reference_number']],
                'product_id'        => $e['product_id'],
                'stock_location_id' => $locationId,
                'movement_type'     => $e['type'],
                'quantity'          => $e['quantity'],
                'balance'           => $e['new_quantity'],
                'reference'         => $e['reference_number'],
                'description'       => $reason . ' (' . $notes . ')',
                'user_id'           => $userId,
                'created_at'        => $now,
                'updated_at'        => $now,
            ], $chunk));
        }

        foreach (array_chunk(array_values(array_unique(array_column($entries, 'product_id'))), 500) as $ids) {
            DB::table('products')->whereIn('id', $ids)->update([
                'stock' => DB::raw('GREATEST(0, (SELECT COALESCE(SUM(' . self::SIGNED_QTY . '), 0) FROM stocks WHERE stocks.product_id = products.id))'),
            ]);
        }
    }

    private function optionLabel(ProductVariation $v): string
    {
        $attrs = $v->getAttributeValue('attributes');
        $attrs = is_array($attrs) ? $attrs : (json_decode((string) $attrs, true) ?: []);
        return $attrs ? implode(', ', array_map(fn ($a) => is_scalar($a) ? (string) $a : json_encode($a), $attrs)) : ($v->sku ?: 'Option #' . $v->id);
    }

    private function describe(array $s): string
    {
        $qty = number_format($s['quantity']);
        $scope = match ($s['scope']) {
            'category' => 'Category: ' . (Category::find($s['category_id'])->name ?? '#' . $s['category_id']) . ' (with sub-categories)',
            'brand'    => 'Brand: ' . (Brand::find($s['brand_id'])->name ?? '#' . $s['brand_id']),
            'selected' => count($s['ids']) . ' selected products',
            default    => 'All products',
        };

        return ($s['method'] === 'set' ? "Set to {$qty} each" : "+{$qty} each") . ' · ' . $scope
            . ' · ' . (StockLocation::find($s['location_id'])->name ?? 'Location #' . $s['location_id'])
            . ($s['reason'] !== 'Bulk stock update' ? ' · ' . $s['reason'] : '');
    }

    private function forgetCaches(): void
    {
        Cache::forget('store_home_v1');
    }
}
