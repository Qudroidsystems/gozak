<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\APIOrderController;
use App\Http\Controllers\Controller;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Storefront\ShopController;
use App\Models\Address;
use App\Models\Order;
use App\Models\ProductImage;
use App\Models\WishlistItem;
use App\Services\OrderPricingService;
use App\Services\OrderTrackingService;
use App\Services\Storefront\CartService;
use App\Services\Storefront\StoreCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * JSON API for the Next.js shop (shop.gozakmart.ng). It returns the same data
 * the Blade web shop shows, by reusing ShopController / StoreCatalog / CartService
 * and the app's order + payment controllers, so prices, stock and payments are
 * identical on the app, the Blade shop and the Next.js shop.
 *
 * Every `url` in these responses is a path like /p/12/slug, /c/3/slug, /brand/4/slug
 * or /deals: the Next.js shop uses the same paths.
 */
class StorefrontController extends Controller
{
    public function __construct(private StoreCatalog $catalog)
    {
    }

    // ── Catalogue (public) ────────────────────────────────────────────────────

    /** GET /api/storefront/bootstrap — store settings + category menu. */
    public function bootstrap(): JsonResponse
    {
        return $this->ok($this->paths([
            'settings'   => $this->catalog->settings(),
            'categories' => $this->catalog->menuCategories()->values()->all(),
        ]));
    }

    /** GET /api/storefront/home */
    public function home(): JsonResponse
    {
        $d = app(ShopController::class)->home()->getData();

        return $this->ok($this->paths([
            'banners'  => collect($d['banners'] ?? [])->values()->all(),
            'deals'    => collect($d['deals'] ?? [])->values()->all(),
            'dealEnds' => $d['dealEnds'] ?? null,
            'top'      => collect($d['top'] ?? [])->values()->all(),
            'sale'     => collect($d['sale'] ?? [])->values()->all(),
            'new'      => collect($d['new'] ?? [])->values()->all(),
            'trending' => collect($d['trending'] ?? [])->values()->all(),
            'featured' => collect($d['featured'] ?? [])->values()->all(),
            'brands'   => collect($d['brands'] ?? [])->values()->all(),
        ]));
    }

    /** GET /api/storefront/category/{id}?sort&min&max&in_stock&discount&page */
    public function category(Request $request, int $id): JsonResponse
    {
        return $this->listing(app(ShopController::class)->category($request, $id)->getData());
    }

    /** GET /api/storefront/brand/{id} */
    public function brand(Request $request, int $id): JsonResponse
    {
        return $this->listing(app(ShopController::class)->brand($request, $id)->getData());
    }

    /** GET /api/storefront/search?q= */
    public function search(Request $request): JsonResponse
    {
        return $this->listing(app(ShopController::class)->search($request)->getData());
    }

    /** GET /api/storefront/deals */
    public function deals(Request $request): JsonResponse
    {
        return $this->listing(app(ShopController::class)->deals($request)->getData());
    }

    /** GET /api/storefront/products/{id} — everything the product page shows. */
    public function product(Request $request, int $id): JsonResponse
    {
        $d = app(ShopController::class)->product($id)->getData();
        $user = auth('sanctum')->user();

        $saved = false;
        if ($user) {
            try {
                $saved = WishlistItem::where('user_id', $user->id)->where('product_id', $id)->exists();
            } catch (\Throwable $e) {
            }
        }

        $cat = $d['category'] ?? null;

        return $this->ok($this->paths([
            'product'   => $d['p'],
            'deal_pct'  => $d['dealPct'] ?? null,
            'deal_ends' => $d['dealEnds'] ?? null,
            'reviews'   => collect($d['reviews'] ?? [])->map(fn ($r) => [
                'id'              => $r->id,
                'user_name'       => $r->user_name,
                'rating'          => (float) $r->rating,
                'comment'         => $r->comment,
                'company_comment' => $r->company_comment,
                'location'        => $r->location,
                'created_at'      => $r->created_at?->toIso8601String(),
            ])->values()->all(),
            'related'   => collect($d['related'] ?? [])->values()->all(),
            'category'  => $cat ? ['id' => $cat->id, 'name' => $cat->name, 'url' => $this->catalog->categoryUrl($cat)] : null,
            'url'       => $d['canonical'] ?? null,
            'saved'     => $saved,
        ]));
    }

    /** POST /api/storefront/cart {items:[{product_id, variation_id?, quantity}]} — priced like the Blade cart. */
    public function cart(Request $request, CartService $cart): JsonResponse
    {
        return $this->ok($this->paths($cart->summaryFor($this->items($request))));
    }

    // ── Checkout (signed in) ──────────────────────────────────────────────────

    /**
     * POST /api/storefront/checkout/place
     * {items, address_id, delivery_option_id?, delivery_fee_payer?, payment_method, return_url}
     * Creates the order with the app's order code, then starts the payment.
     * Response data: {order_id, authorization_url|null, reference?, message?, notice?}
     */
    public function place(Request $request, CartService $cart): JsonResponse
    {
        $data = $request->validate([
            'address_id'         => 'required|integer',
            'delivery_option_id' => 'nullable|string|max:40',
            'delivery_fee_payer' => 'nullable|in:now,on_delivery',
            'payment_method'     => 'required|string|max:50',
            'return_url'         => 'nullable|url|max:500',
        ], [
            'address_id.required'     => 'Please add or choose a delivery address.',
            'payment_method.required' => 'Please choose how you want to pay.',
        ]);

        $user  = $request->user();
        $items = $this->items($request);
        if (!$items) {
            return $this->fail('Your cart is empty.', 422);
        }

        $summary = $cart->summaryFor($items);
        if (!empty($summary['problems'])) {
            return $this->fail('Some items in your cart need your attention before checkout.', 422, ['problems' => $summary['problems']]);
        }

        $address = Address::where('id', $data['address_id'])->where('user_id', $user->id)->first();
        if (!$address) {
            return $this->fail('Please choose a delivery address.', 422);
        }

        $addr = array_filter([
            'name'            => $address->name ?: trim($user->first_name . ' ' . $user->last_name),
            'street'          => $address->street,
            'city'            => $address->city,
            'state'           => $address->state,
            'lga'             => $address->lga,
            'landmark'        => $address->landmark,
            'address_type'    => $address->address_type,
            'alternate_phone' => $address->alternate_phone,
            'postal_code'     => $address->postal_code,
            'country'         => $address->country ?: 'Nigeria',
            'phone_number'    => $address->phone_number,
            'latitude'        => $address->latitude,
            'longitude'       => $address->longitude,
        ], fn ($v) => $v !== null && $v !== '');

        $payload = array_filter([
            'payment_method'                   => $data['payment_method'],
            'shipping_address'                 => $addr,
            'billing_address_same_as_shipping' => true,
            'items'                            => $items,
            'delivery_option_id'               => $data['delivery_option_id'] ?? null,
            'delivery_fee_payer'               => $data['delivery_fee_payer'] ?? 'now',
            'channel'                          => 'app',
        ], fn ($v) => $v !== null);

        $sub = Request::create('/api/orders', 'POST', $payload);
        $sub->setUserResolver(fn () => $user);
        try {
            $res = $this->json(app(APIOrderController::class)->store($sub, app(OrderPricingService::class)));
        } catch (ValidationException $e) {
            return $this->fail(collect($e->errors())->flatten()->first() ?: 'Please check your order and try again.', 422);
        }

        if (empty($res['success']) || empty($res['order']['id'])) {
            $msg = $res['message'] ?? 'We could not place your order. Please try again.';
            if (!empty($res['errors'])) {
                $msg = collect($res['errors'])->flatten()->first() ?: $msg;
            }
            return $this->fail($msg, 422);
        }

        $orderId = (string) $res['order']['id'];
        $pay = $this->startPayment($user, $orderId, $data['payment_method'], $data['return_url'] ?? null);

        return $this->ok($pay + [
            'order_id' => $orderId,
            'notice'   => !empty($res['price_changed']) ? ($res['message'] ?? null) : null,
        ]);
    }

    /** POST /api/storefront/orders/{id}/pay {payment_method?, return_url} — retry payment for an unpaid order. */
    public function pay(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'payment_method' => 'nullable|string|max:50',
            'return_url'     => 'nullable|url|max:500',
        ]);
        $order = Order::where('user_id', $request->user()->id)->findOrFail($id);
        if ($order->isPaid()) {
            return $this->fail('This order is already paid.', 422);
        }
        if ($order->status === 'cancelled') {
            return $this->fail('This order was cancelled.', 422);
        }

        $gateway = ($data['payment_method'] ?? null) ?: $order->payment_method;
        return $this->ok($this->startPayment($request->user(), (string) $order->id, $gateway, $data['return_url'] ?? null) + ['order_id' => (string) $order->id]);
    }

    private function startPayment($user, string $orderId, ?string $gateway, ?string $returnUrl): array
    {
        $sub = Request::create('/api/payment/initialize', 'POST', array_filter([
            'order_id'   => $orderId,
            'email'      => $user->email,
            'gateway'    => in_array($gateway, ['paystack', 'opay'], true) ? $gateway : null,
            'return_url' => $returnUrl,
        ]));
        $sub->setUserResolver(fn () => $user);

        try {
            $res = $this->json(app(PaymentController::class)->initializePayment($sub));
        } catch (\Throwable $e) {
            Log::error('Storefront API: payment start failed: ' . $e->getMessage());
            $res = [];
        }
        $url = $res['data']['authorization_url'] ?? null;

        if (empty($res['success']) || !$url) {
            return [
                'authorization_url' => null,
                'message'           => ($res['message'] ?? 'We could not start the payment.') . ' Your order is saved. You can pay for it from your order page.',
            ];
        }
        return ['authorization_url' => $url, 'reference' => $res['data']['reference'] ?? null];
    }

    // ── My account (signed in) ────────────────────────────────────────────────

    /** GET /api/storefront/orders?page= */
    public function orders(Request $request): JsonResponse
    {
        $page = Order::where('user_id', $request->user()->id)
            ->with(['items:id,order_id,product_id,title,image,quantity,price', 'items.product:id,thumbnail'])
            ->latest()
            ->paginate(10);

        $rows = collect($page->items())->map(function (Order $o) {
            $first = $o->items->first();
            return [
                'id'         => (string) $o->id,
                'number'     => $o->invoice_number ?? ('#' . strtoupper(substr($o->id, 0, 8))),
                'title'      => $first?->title ?? 'Order',
                'more'       => max(0, $o->items->count() - 1),
                'image'      => $first ? ProductImage::publicUrl($first->image ?: $first->product?->thumbnail) : null,
                'status'     => $o->status,
                'paid'       => (bool) $o->isPaid(),
                'total'      => (float) $o->total_amount,
                'created_at' => $o->created_at?->toIso8601String(),
            ];
        })->values()->all();

        return $this->ok(['orders' => $rows, 'pagination' => $this->pagination($page)]);
    }

    /** GET /api/storefront/orders/{id} — order, items, address and tracking. */
    public function order(Request $request, string $id, OrderTrackingService $tracking): JsonResponse
    {
        $order = Order::where('user_id', $request->user()->id)
            ->with(['items.product:id,title,thumbnail', 'shippingAddress'])
            ->findOrFail($id);

        try {
            $track = $tracking->tracking($order);
        } catch (\Throwable $e) {
            $track = ['steps' => [], 'history' => []];
        }

        $addr = $order->shippingAddress;

        return $this->ok($this->paths([
            'id'             => (string) $order->id,
            'number'         => $order->invoice_number ?? ('#' . strtoupper(substr($order->id, 0, 8))),
            'status'         => $order->status,
            'paid'           => (bool) $order->isPaid(),
            'payment_method' => $order->payment_method,
            'created_at'     => $order->created_at?->toIso8601String(),
            'total'          => (float) $order->total_amount,
            'shipping'       => (float) $order->shipping_cost,
            'tax'            => (float) $order->tax_cost,
            'items'          => $order->items->map(function ($it) {
                $opts = $it->selected_variation;
                if (is_string($opts)) {
                    $opts = json_decode($opts, true);
                }
                return [
                    'product_id' => $it->product_id,
                    'title'      => $it->title,
                    'url'        => $it->product ? route('store.product', ['id' => $it->product_id, 'slug' => Str::slug($it->title ?: 'item') ?: 'item']) : null,
                    'image'      => ProductImage::publicUrl($it->image ?: $it->product?->thumbnail),
                    'options'    => is_array($opts) ? $opts : [],
                    'quantity'   => (int) $it->quantity,
                    'price'      => (float) $it->price,
                ];
            })->values()->all(),
            'address'        => $addr ? [
                'name'         => $addr->name,
                'street'       => $addr->street,
                'lga'          => $addr->lga,
                'city'         => $addr->city,
                'state'        => $addr->state,
                'phone_number' => $addr->phone_number,
            ] : null,
            'tracking'       => $track,
        ]));
    }

    /** GET /api/storefront/wishlist */
    public function wishlist(Request $request): JsonResponse
    {
        $ids = [];
        try {
            $ids = WishlistItem::where('user_id', $request->user()->id)->latest()->pluck('product_id')->all();
        } catch (\Throwable $e) {
        }
        $products = $ids
            ? $this->catalog->query()->whereIn('products.id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))
            : collect();

        return $this->ok($this->paths(['items' => $this->catalog->cards($products)->values()->all()]));
    }

    /** POST /api/storefront/wishlist/toggle {product_id} → {saved} */
    public function toggleWishlist(Request $request): JsonResponse
    {
        $data = $request->validate(['product_id' => 'required|integer|exists:products,id']);
        $uid = $request->user()->id;
        $existing = WishlistItem::where('user_id', $uid)->where('product_id', $data['product_id'])->first();
        if ($existing) {
            $existing->delete();
            return $this->ok(['saved' => false], 'Removed from saved items');
        }
        WishlistItem::create(['user_id' => $uid, 'product_id' => $data['product_id']]);
        return $this->ok(['saved' => true], 'Saved. Find it under Account › Saved items');
    }

    /** GET /api/storefront/addresses */
    public function addresses(Request $request): JsonResponse
    {
        return $this->ok([
            'addresses' => Address::where('user_id', $request->user()->id)
                ->orderByDesc('is_default')->latest()->get()
                ->map(fn ($a) => $this->address($a))->values()->all(),
        ]);
    }

    /** POST /api/storefront/addresses  ·  PUT /api/storefront/addresses/{id} */
    public function saveAddress(Request $request, ?int $id = null): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:255',
            'phone_number'    => ['required', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'alternate_phone' => ['nullable', 'string', 'max:20', 'regex:/^\+?[0-9\s\-]{7,20}$/'],
            'street'          => 'required|string|max:255',
            'landmark'        => 'nullable|string|max:255',
            'city'            => 'required|string|max:255',
            'lga'             => 'nullable|string|max:255',
            'state'           => 'required|string|max:255',
            'address_type'    => 'nullable|in:home,office,other',
            'latitude'        => 'nullable|numeric|between:-90,90',
            'longitude'       => 'nullable|numeric|between:-180,180',
            'is_default'      => 'nullable|boolean',
        ], [
            'phone_number.regex' => 'Enter a valid phone number, e.g. 0803 123 4567.',
        ]);

        $uid = $request->user()->id;
        $address = $id ? Address::where('user_id', $uid)->findOrFail($id) : new Address(['user_id' => $uid]);
        $first = !Address::where('user_id', $uid)->exists();

        DB::transaction(function () use ($address, $data, $request, $first, $uid) {
            $makeDefault = $first || $request->boolean('is_default');
            if ($makeDefault) {
                Address::where('user_id', $uid)->update(['is_default' => false]);
            }
            $address->fill(collect($data)->except(['is_default'])->all() + ['country' => 'Nigeria']);
            $address->user_id = $uid;
            $address->is_default = $makeDefault || (bool) $address->is_default;
            $address->save();
        });

        return $this->ok(['address' => $this->address($address->fresh())], 'Address saved');
    }

    /** DELETE /api/storefront/addresses/{id} */
    public function deleteAddress(Request $request, int $id): JsonResponse
    {
        $uid = $request->user()->id;
        $address = Address::where('user_id', $uid)->findOrFail($id);
        $wasDefault = $address->is_default;
        $address->delete();
        if ($wasDefault) {
            Address::where('user_id', $uid)->latest()->first()?->update(['is_default' => true]);
        }
        return $this->ok([], 'Address removed');
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function address(Address $a): array
    {
        return [
            'id'              => $a->id,
            'name'            => $a->name,
            'phone_number'    => $a->phone_number,
            'alternate_phone' => $a->alternate_phone,
            'street'          => $a->street,
            'landmark'        => $a->landmark,
            'city'            => $a->city,
            'lga'             => $a->lga,
            'state'           => $a->state,
            'address_type'    => $a->address_type,
            'latitude'        => $a->latitude !== null ? (float) $a->latitude : null,
            'longitude'       => $a->longitude !== null ? (float) $a->longitude : null,
            'is_default'      => (bool) $a->is_default,
        ];
    }

    /** Listing page data (category / brand / search / deals) as JSON. */
    private function listing(array $d): JsonResponse
    {
        $cat = $d['category'] ?? null;
        $brand = $d['brand'] ?? null;

        return $this->ok($this->paths([
            'title'      => $d['title'] ?? '',
            'term'       => $d['term'] ?? null,
            'sort'       => $d['sort'] ?? 'popular',
            'min'        => $d['min'] ?? null,
            'max'        => $d['max'] ?? null,
            'deal_ends'  => $d['dealEnds'] ?? null,
            'category'   => $cat ? [
                'id'     => $cat->id,
                'name'   => $cat->name,
                'url'    => $this->catalog->categoryUrl($cat),
                'parent' => $cat->parent ? ['id' => $cat->parent->id, 'name' => $cat->parent->name, 'url' => $this->catalog->categoryUrl($cat->parent)] : null,
            ] : null,
            'brand'      => $brand ? ['id' => $brand->id, 'name' => $brand->name, 'logo' => ProductImage::publicUrl($brand->logo)] : null,
            'subcats'    => collect($d['subcats'] ?? [])->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'url' => $this->catalog->categoryUrl($c)])->values()->all(),
            'items'      => collect($d['cards'] ?? [])->values()->all(),
            'pagination' => $this->pagination($d['page']),
        ]));
    }

    private function pagination(LengthAwarePaginator $p): array
    {
        return [
            'page'      => $p->currentPage(),
            'last_page' => $p->lastPage(),
            'per_page'  => $p->perPage(),
            'total'     => $p->total(),
        ];
    }

    /** Cart lines sent by the client, merged and cleaned up. */
    private function items(Request $request): array
    {
        $request->validate([
            'items'                => 'required|array|max:' . CartService::MAX_LINES,
            'items.*.product_id'   => 'required|integer|min:1',
            'items.*.variation_id' => 'nullable|integer|min:1',
            'items.*.quantity'     => 'required|integer|min:1|max:' . CartService::MAX_QTY,
        ]);

        $lines = [];
        foreach ($request->input('items', []) as $it) {
            $key = (int) $it['product_id'] . ':' . (int) ($it['variation_id'] ?? 0);
            $lines[$key] = ($lines[$key] ?? 0) + (int) $it['quantity'];
        }

        $out = [];
        foreach ($lines as $key => $qty) {
            [$pid, $vid] = array_map('intval', explode(':', $key));
            $out[] = array_filter([
                'product_id'   => $pid,
                'variation_id' => $vid ?: null,
                'quantity'     => min(CartService::MAX_QTY, $qty),
            ], fn ($v) => $v !== null);
        }
        return $out;
    }

    /**
     * Turns this server's own web-shop links (https://host/p/1/x) into paths
     * (/p/1/x) anywhere in the data, so the Next.js shop can use them directly.
     */
    private function paths($data)
    {
        $root = rtrim(url('/'), '/');
        $strip = function ($v) use (&$strip, $root) {
            if ($v instanceof \Illuminate\Support\Collection) {
                $v = $v->all();
            }
            if (is_array($v)) {
                foreach ($v as $k => $x) {
                    $v[$k] = $strip($x);
                }
                return $v;
            }
            if (is_string($v) && str_starts_with($v, $root . '/')) {
                $path = substr($v, strlen($root));
                if (preg_match('#^/(p|c|brand)/\d+#', $path) || preg_match('#^/(deals|search|help)(\?|$)#', $path)) {
                    return $path;
                }
            }
            return $v;
        };
        return $strip($data);
    }

    private function json($response): array
    {
        return $response instanceof JsonResponse ? ($response->getData(true) ?: []) : [];
    }

    private function ok(array $data, ?string $message = null): JsonResponse
    {
        return response()->json(array_filter(['success' => true, 'message' => $message], fn ($v) => $v !== null) + ['data' => $data]);
    }

    private function fail(string $message, int $status = 400, array $extra = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message] + $extra, $status);
    }
}
