<?php

namespace App\Http\Controllers;

use App\Support\Money;
use Yajra\DataTables\Facades\DataTables;
use App\Models\Brand;
use App\Models\Product;
use App\Models\Category;
use App\Models\Unit;
use App\Models\LightningDeal;
use Illuminate\Http\Request;
use App\Models\ProductReview;
use App\Exports\ProductsExport;
use App\Imports\ProductsImport;
use App\Http\Controllers\Controller;
use App\Services\LightningDealNotificationService;
use App\Services\ProductMediaService;
use App\Models\Stock;
use App\Models\StockLocation;
use App\Models\Variant;
use App\Models\ProductVariation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:View product|Create product|Update product|Delete product', ['only' => ['index', 'show', 'data']]);
        $this->middleware('permission:Create product', ['only' => ['store']]);
        $this->middleware('permission:Update product', ['only' => ['edit', 'update', 'updateFlags', 'bulkUpdateFlags', 'updateVariation']]);
        $this->middleware('permission:Delete product', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        $pagetitle = "Product Management";

        $brands    = Brand::orderBy('name')->get();
        $categories = Category::whereNull('parent_id')->with('children')->orderBy('name')->get();
        $units     = Unit::orderBy('name')->get();

        $analytics = [
            'total_products'   => Product::count(),
            'total_revenue'    => Product::sum('price'),
            'total_cost_value' => Product::sum('cost_price'),
            'low_stock_count'  => Product::where('stock', '<=', 10)->where('stock', '>', 0)->count(),
            'top_products'     => Product::orderBy('sold_quantity', 'desc')->limit(5)->get(),
        ];

        $imageStats = $this->imageStats();

        return view('products.index', compact('brands', 'categories', 'units', 'pagetitle', 'analytics', 'imageStats'));
    }

    /**
     * How many products have photos uploaded (cover photo or gallery), how many
     * don't, and which categories have the most products still without photos.
     */
    private function imageStats(): array
    {
        $total = Product::count();
        $withPhotos = Product::hasPhotos()->count();
        $withGallery = Product::whereHas('images', fn ($i) => $i->photos())->count();
        $withVideo = Product::whereHas('images', fn ($i) => $i->videos())->count();
        $coverOnly = Product::whereNotNull('thumbnail')->where('thumbnail', '!=', '')
            ->whereDoesntHave('images', fn ($i) => $i->photos())->count();

        $missingByCat = Product::missingPhotos()
            ->selectRaw('category_id, COUNT(*) as missing')
            ->groupBy('category_id')
            ->orderByDesc('missing')
            ->limit(10)
            ->get();
        $totalsByCat = Product::whereIn('category_id', $missingByCat->pluck('category_id')->filter())
            ->selectRaw('category_id, COUNT(*) as total')
            ->groupBy('category_id')
            ->pluck('total', 'category_id');
        $catNames = Category::whereIn('id', $missingByCat->pluck('category_id')->filter())->pluck('name', 'id');

        return [
            'total'        => $total,
            'with_photos'  => $withPhotos,
            'missing'      => $total - $withPhotos,
            'with_gallery' => $withGallery,
            'cover_only'   => $coverOnly,
            'with_video'   => $withVideo,
            'coverage'     => $total > 0 ? round($withPhotos / $total * 100, 1) : 0,
            'by_category'  => $missingByCat->map(fn ($r) => [
                'id'      => $r->category_id,
                'name'    => $r->category_id ? ($catNames[$r->category_id] ?? 'Category #' . $r->category_id) : 'Uncategorized',
                'missing' => (int) $r->missing,
                'total'   => (int) ($r->category_id ? ($totalsByCat[$r->category_id] ?? $r->missing) : $r->missing),
            ])->values()->all(),
        ];
    }

    /** Yajra DataTable endpoint (filters: category_id, brand_id, stock, app_filter). */
    public function data(Request $request)
    {
        $query = Product::query()
            ->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoin('brands', 'brands.id', '=', 'products.brand_id')
            ->select('products.*', 'categories.name as category_name', 'brands.name as brand_name')
            ->withSum('orderItems as sold_total', 'quantity')
            ->withLedgerStock()   // live stock for every row in one query
            ->when($request->filled('category_id'), function ($q) use ($request) {
                // include the chosen category's sub-categories
                $ids = Category::where('id', $request->category_id)->orWhere('parent_id', $request->category_id)->pluck('id');
                $q->whereIn('products.category_id', $ids);
            })
            ->when($request->filled('brand_id'), fn ($q) => $q->where('products.brand_id', $request->brand_id))
            ->when($request->stock === 'in_stock', fn ($q) => $q->where('products.stock', '>', 10))
            ->when($request->stock === 'low_stock', fn ($q) => $q->whereBetween('products.stock', [1, 10]))
            ->when($request->stock === 'out_of_stock', fn ($q) => $q->where('products.stock', '<=', 0))
            ->when($request->app_filter === 'new', fn ($q) => $q->where('products.is_new', true))
            ->when($request->app_filter === 'trending', fn ($q) => $q->where('products.is_trending', true))
            ->when($request->app_filter === 'top_rated', fn ($q) => $q->where('products.is_top_rated', true))
            ->when($request->app_filter === 'on_sale', fn ($q) => $q->where('products.sale_price', '>', 0)->whereColumn('products.sale_price', '<', 'products.price'))
            ->when($request->app_filter === 'featured', fn ($q) => $q->where('products.is_featured', true))
            // Photos: with / without / cover photo only (no gallery) / has a video
            ->when($request->image_filter === 'with', fn ($q) => $q->hasPhotos())
            ->when($request->image_filter === 'without', fn ($q) => $q->missingPhotos())
            ->when($request->image_filter === 'cover_only', fn ($q) => $q
                ->where('products.thumbnail', '!=', '')->whereNotNull('products.thumbnail')
                ->whereDoesntHave('images', fn ($i) => $i->photos()))
            ->when($request->image_filter === 'gallery', fn ($q) => $q->whereHas('images', fn ($i) => $i->photos()))
            ->when($request->image_filter === 'video', fn ($q) => $q->whereHas('images', fn ($i) => $i->videos()));

        $user = $request->user();
        $canUpdate = $user->can('Update product');

        return DataTables::eloquent($query)
            ->addColumn('checkbox', fn ($p) => '<input type="checkbox" class="row-select form-check-input" value="' . $p->id . '">')
            ->addColumn('product', function ($p) {
                $img = $p->thumbnail
                    ? '<img src="' . e(asset('storage/' . $p->thumbnail)) . '" class="gz-thumb" alt="">'
                    : '<span class="gz-thumb d-inline-flex align-items-center justify-content-center"><i class="bi bi-image text-muted"></i></span>';
                return '<div class="d-flex align-items-center gap-2">' . $img . '<div>'
                    . '<a href="' . route('web.products.show', $p->id) . '" class="fw-semibold text-reset">' . e(Str::limit($p->title, 50)) . '</a>'
                    . '<small class="d-block text-muted">SKU: <span class="fw-semibold">' . e($p->sku) . '</span> · ' . ($p->product_type === 'variable' ? 'Variable' : 'Simple')
                    . ($p->brand_name ? ' · ' . e($p->brand_name) : '') . '</small></div></div>';
            })
            ->editColumn('barcode', fn ($p) => $p->barcode
                ? '<span class="badge bg-info-subtle text-info">' . e($p->barcode) . '</span> <button class="btn btn-sm btn-link p-0 ms-1" onclick="copyBarcode(\'' . e($p->barcode) . '\')" title="Copy barcode"><i class="bi bi-copy"></i></button>'
                : '<span class="text-muted small">Auto-generated</span>')
            ->addColumn('category', fn ($p) => e($p->category_name ?? 'Uncategorized'))
            ->editColumn('cost_price', fn ($p) => $p->cost_price ? '<span class="fw-bold">' . e(Money::fmt($p->cost_price)) . '</span>' : '<span class="text-muted">-</span>')
            ->editColumn('price', function ($p) {
                if ($p->sale_price && $p->sale_price < $p->price && $p->price > 0) {
                    $d = round((($p->price - $p->sale_price) / $p->price) * 100);
                    return '<del class="text-muted small">' . e(Money::fmt($p->price)) . '</del><br><span class="text-danger fw-bold">' . e(Money::fmt($p->sale_price)) . '</span> <span class="badge bg-danger">-' . $d . '%</span>';
                }
                return '<span class="fw-bold">' . e(Money::fmt($p->price)) . '</span>';
            })
            ->addColumn('margin', function ($p) {
                if (!$p->cost_price || $p->cost_price <= 0) {
                    return '<span class="text-muted">-</span>';
                }
                $pct = ((($p->sale_price ?: $p->price) - $p->cost_price) / $p->cost_price) * 100;
                $cls = $pct >= 50 ? 'bg-success-subtle text-success' : ($pct >= 20 ? 'bg-warning-subtle text-warning' : 'bg-danger-subtle text-danger');
                return '<span class="badge ' . $cls . '">' . number_format($pct, 1) . '%</span>';
            })
            ->editColumn('stock', function ($p) {
                $s = $p->current_stock;
                if ($s > 10) return '<span class="badge bg-success-subtle text-success">' . $s . ' units</span>';
                if ($s > 0)  return '<span class="badge bg-warning-subtle text-warning">' . $s . ' units (low)</span>';
                return '<span class="badge bg-danger-subtle text-danger">Out of stock</span>';
            })
            ->addColumn('sold', fn ($p) => '<span class="fw-semibold">' . (int) ($p->sold_total ?? 0) . '</span>')
            ->addColumn('flags', function ($p) use ($canUpdate) {
                $dis = $canUpdate ? '' : ' disabled';
                $f = fn ($flag, $label, $cls) => '<div class="form-check form-switch mb-0"><input class="form-check-input flag-toggle" type="checkbox" data-id="' . $p->id . '" data-flag="' . $flag . '" id="' . $flag . '_' . $p->id . '"' . ($p->$flag ? ' checked' : '') . $dis . '>'
                    . '<label class="form-check-label small fw-semibold ' . $cls . '" for="' . $flag . '_' . $p->id . '">' . $label . '</label></div>';
                return '<div class="d-flex flex-wrap gap-2 align-items-center">' . $f('is_new', 'New', 'text-success') . $f('is_trending', '🔥 Hot', 'text-danger') . $f('is_top_rated', '⭐ Top', 'text-warning') . '</div>';
            })
            ->editColumn('is_featured', fn ($p) => $p->is_featured
                ? '<span class="badge bg-primary-subtle text-primary"><i class="bi bi-star-fill text-warning me-1"></i>Featured</span>'
                : '<span class="badge bg-secondary-subtle text-secondary">Regular</span>')
            ->addColumn('action', function ($p) use ($user) {
                $h = '<div class="dropdown"><button class="btn btn-soft-secondary btn-sm" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button><ul class="dropdown-menu dropdown-menu-end">'
                    . '<li><a class="dropdown-item" href="' . route('web.products.show', $p->id) . '">View</a></li>';
                if ($user->can('Update product')) {
                    $h .= '<li><a class="dropdown-item edit-item-btn" href="javascript:void(0);" data-id="' . $p->id . '">Edit</a></li>';
                    $h .= '<li><a class="dropdown-item" href="' . route('web.catalog.products.media.show', $p->id) . '">Photos, video & specs</a></li>';
                }
                if ($user->can('Delete product')) {
                    $h .= '<li><a class="dropdown-item remove-item-btn text-danger" href="javascript:void(0);" data-id="' . $p->id . '">Delete</a></li>';
                }
                return $h . '</ul></div>';
            })
            ->filterColumn('product', function ($q, $k) {
                $q->where(fn ($w) => $w->where('products.title', 'like', "%{$k}%")
                    ->orWhere('products.sku', 'like', "%{$k}%")
                    ->orWhere('products.barcode', 'like', "%{$k}%")
                    ->orWhere('brands.name', 'like', "%{$k}%"));
            })
            ->filterColumn('category', fn ($q, $k) => $q->where('categories.name', 'like', "%{$k}%"))
            ->orderColumn('product', 'products.title $1')
            ->orderColumn('category', 'categories.name $1')
            ->orderColumn('sold', 'sold_total $1')
            ->rawColumns(['checkbox', 'product', 'barcode', 'cost_price', 'price', 'margin', 'stock', 'sold', 'flags', 'is_featured', 'action'])
            ->toJson();
    }

    public function create()
    {
        $brands     = Brand::orderBy('name')->get();
        $categories = Category::whereNull('parent_id')->with('children')->orderBy('name')->get();
        $units      = Unit::orderBy('name')->get();

        return response()->json([
            'brands'     => $brands,
            'categories' => $categories,
            'units'      => $units,
        ]);
    }

    public function edit($id)
    {
        $product = Product::with([
            'brand', 'category', 'images', 'attributes', 'variations', 'units'
        ])->findOrFail($id);

        $units = Unit::orderBy('name')->get();

        // Get the primary unit (first unit with quantity_per_unit = 1 or simply the first one)
        $primaryUnit = $product->units->first();

        $attributes = $product->attributes->map(function ($attr) {
            $values = is_array($attr->values)
                ? implode(', ', $attr->values)
                : ($attr->values ?? '');
            return [
                'name'         => $attr->name,
                'values'       => $values,
                'variant_id'   => $attr->variant_id ?? null,
                'display_type' => $attr->display_type ?? null,
            ];
        })->toArray();

        // Current stock per variation (one grouped query) so the form can show it.
        $variationStock = Stock::where('product_id', $product->id)
            ->whereNotNull('product_variant_id')
            ->selectRaw('product_variant_id, SUM(CASE
                    WHEN type IN ("in", "adjustment", "transfer_in", "return") THEN quantity
                    WHEN type IN ("out", "damage", "transfer") THEN -quantity
                    ELSE 0 END) as qty')
            ->groupBy('product_variant_id')
            ->pluck('qty', 'product_variant_id');

        $variations = $product->variations->map(function ($var) use ($variationStock) {
            $attributes = is_array($var->attributes)
                ? $var->attributes
                : (json_decode($var->attributes, true) ?? []);
            return [
                'id'         => $var->id,
                'sku'        => $var->sku ?? '',
                'barcode'    => $var->barcode ?? '',
                'price'      => $var->price ?? 0,
                'cost_price' => $var->cost_price ?? 0,
                'sale_price' => $var->sale_price ?? null,
                'image'      => $var->image ? asset('storage/' . $var->image) : null,
                'image_path' => $var->image, // Store the actual path for update
                'attributes' => $attributes,
                'stock'      => max(0, (int) ($variationStock[$var->id] ?? 0)),
            ];
        })->toArray();

        // Get additional units (excluding primary)
        $additionalUnits = $product->units->skip(1)->map(function ($unit) {
            return [
                'unit_id'           => $unit->id,
                'quantity_per_unit' => $unit->pivot->quantity_per_unit,
            ];
        })->toArray();

        return response()->json([
            'id'               => $product->id,
            'title'            => $product->title,
            'sku'              => $product->sku,
            'barcode'          => $product->barcode ?? '',
            'price'            => $product->price,
            'cost_price'       => $product->cost_price ?? 0,
            'sale_price'       => $product->sale_price ?? null,
            'description'      => $product->description ?? '',
            'product_type'     => $product->product_type ?? 'simple',
            'is_featured'      => (bool) $product->is_featured,
            'is_new'           => (bool) $product->is_new,
            'is_trending'      => (bool) $product->is_trending,
            'is_top_rated'     => (bool) $product->is_top_rated,
            'brand_id'         => $product->brand_id,
            'category_id'      => $product->category_id,
            'primary_unit_id'  => $primaryUnit?->id,
            'additional_units' => $additionalUnits,
            'thumbnail'  => $product->thumbnail ? asset('storage/' . $product->thumbnail) : null,
            'gallery'    => $product->images->map(function ($img) {
                return ['id' => $img->id, 'url' => asset('storage/' . $img->image_path)];
            })->toArray(),
            'attributes' => $attributes,
            'variations' => $variations,
            'units'      => $units,
            'media_url'  => route('web.catalog.products.media.show', $product->id),
        ]);
    }

    public function store(Request $request)
    {
        $request->merge([
            'is_featured'  => $request->has('is_featured'),
            'is_new'       => $request->has('is_new'),
            'is_trending'  => $request->has('is_trending'),
            'is_top_rated' => $request->has('is_top_rated'),
        ]);

        $rules = [
            'title'                      => 'required|string|max:255',
            'sku'                        => 'required|string|unique:products,sku',
            'barcode'                    => 'nullable|string|unique:products,barcode',
            'price'                      => 'required|numeric|min:0',
            'cost_price'                 => 'nullable|numeric|min:0',
            'sale_price'                 => 'nullable|numeric|min:0|lt:price',
            'thumbnail'                  => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'images.*'                   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'brand_id'                   => 'nullable|exists:brands,id',
            'category_id'                => 'nullable|exists:categories,id',
            'primary_unit_id'            => 'required|exists:units,id',
            'description'                => 'nullable|string',
            'product_type'               => 'required|in:simple,variable',
            'is_featured'                => 'boolean',
            'is_new'                     => 'boolean',
            'is_trending'                => 'boolean',
            'is_top_rated'               => 'boolean',
            'units.*.unit_id'            => 'nullable|exists:units,id|distinct',
            'units.*.quantity_per_unit'  => 'nullable|numeric|min:0.01',
            'variations.*.sku'           => 'nullable|string',
            'variations.*.barcode'       => 'nullable|string|max:50',
            'variations.*.price'         => 'required|numeric|min:0',
            'variations.*.cost_price'    => 'nullable|numeric|min:0',
            'variations.*.sale_price'    => 'nullable|numeric|min:0',
            'variations.*.image'         => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'variations.*.add_stock'     => 'nullable|integer|min:0|max:1000000',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()], 422);
        }

        try {
            $thumbnailPath = null;
            if ($request->hasFile('thumbnail')) {
                $thumbnailPath = app(ProductMediaService::class)->storeThumbnail($request->file('thumbnail'));
            }

            $product = Product::create([
                'title'        => $request->title,
                'sku'          => $request->sku,
                'barcode'      => $request->barcode ?? $this->generateMainBarcode($request->sku),
                'price'        => $request->price,
                'cost_price'   => $request->cost_price,
                'sale_price'   => $request->sale_price,
                'stock'        => 0,
                'thumbnail'    => $thumbnailPath,
                'description'  => $request->description,
                'product_type' => $request->product_type,
                'is_featured'  => $request->boolean('is_featured'),
                'is_new'       => $request->boolean('is_new'),
                'is_trending'  => $request->boolean('is_trending'),
                'is_top_rated' => $request->boolean('is_top_rated'),
                'brand_id'     => $request->brand_id,
                'category_id'  => $request->category_id,
            ]);

            $this->syncUnits($product, $request);
            $this->syncImages($product, $request);
            $this->syncAttributesAndVariations($product, $request, false);

            return response()->json(['success' => true, 'message' => 'Product created successfully'], 201);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to create product: ' . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);

        // Log the request for debugging
        \Log::info('Update Product - Request Data', [
            'product_id' => $id,
            'sku' => $request->sku,
            'current_sku' => $product->sku,
            'barcode' => $request->barcode,
            'current_barcode' => $product->barcode
        ]);

        $request->merge([
            'is_featured'  => $request->has('is_featured'),
            'is_new'       => $request->has('is_new'),
            'is_trending'  => $request->has('is_trending'),
            'is_top_rated' => $request->has('is_top_rated'),
        ]);

        // Validation rules without SKU and Barcode unique constraints
        $rules = [
            'title'                      => 'required|string|max:255',
            'price'                      => 'required|numeric|min:0',
            'cost_price'                 => 'nullable|numeric|min:0',
            'sale_price'                 => 'nullable|numeric|min:0|lt:price',
            'thumbnail'                  => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'images.*'                   => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'brand_id'                   => 'nullable|exists:brands,id',
            'category_id'                => 'nullable|exists:categories,id',
            'primary_unit_id'            => 'required|exists:units,id',
            'description'                => 'nullable|string',
            'product_type'               => 'required|in:simple,variable',
            'is_featured'                => 'boolean',
            'is_new'                     => 'boolean',
            'is_trending'                => 'boolean',
            'is_top_rated'               => 'boolean',
            'units.*.unit_id'            => 'nullable|exists:units,id|distinct',
            'units.*.quantity_per_unit'  => 'nullable|numeric|min:0.01',
            'variations.*.sku'           => 'nullable|string',
            'variations.*.barcode'       => 'nullable|string|max:50',
            'variations.*.price'         => 'required|numeric|min:0',
            'variations.*.cost_price'    => 'nullable|numeric|min:0',
            'variations.*.sale_price'    => 'nullable|numeric|min:0',
            'variations.*.image'         => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:5120',
            'variations.*.add_stock'     => 'nullable|integer|min:0|max:1000000',
            'variations.*.existing_image' => 'nullable|string', // For keeping existing images
        ];

        $validator = Validator::make($request->all(), $rules);

        // Add custom validation for SKU and Barcode
        $validator->after(function ($validator) use ($request, $product) {
            // Check SKU uniqueness - ONLY if SKU is being changed
            if ($request->filled('sku')) {
                // If SKU is different from current, check uniqueness
                if ($request->sku !== $product->sku) {
                    $exists = Product::where('sku', $request->sku)->exists();
                    if ($exists) {
                        $validator->errors()->add('sku', 'The SKU has already been taken.');
                    }
                }
            }

            // Check Barcode uniqueness - ONLY if Barcode is being changed and is not null
            if ($request->filled('barcode')) {
                // If Barcode is different from current, check uniqueness
                if ($request->barcode !== $product->barcode) {
                    $exists = Product::where('barcode', $request->barcode)->exists();
                    if ($exists) {
                        $validator->errors()->add('barcode', 'The barcode has already been taken.');
                    }
                }
            }
        });

        if ($validator->fails()) {
            \Log::error('Validation failed:', $validator->errors()->toArray());
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = [
                'title'        => $request->title,
                'sku'          => $request->sku,
                'price'        => $request->price,
                'cost_price'   => $request->cost_price,
                'sale_price'   => $request->sale_price,
                'description'  => $request->description,
                'product_type' => $request->product_type,
                'brand_id'     => $request->brand_id,
                'category_id'  => $request->category_id,
                'is_featured'  => $request->boolean('is_featured'),
                'is_new'       => $request->boolean('is_new'),
                'is_trending'  => $request->boolean('is_trending'),
                'is_top_rated' => $request->boolean('is_top_rated'),
            ];

            // Handle barcode
            if ($request->filled('barcode')) {
                $data['barcode'] = $request->barcode;
            } else {
                $data['barcode'] = $this->generateMainBarcode($request->sku);
            }

            // Handle thumbnail
            if ($request->hasFile('thumbnail')) {
                if ($product->thumbnail) {
                    Storage::disk('public')->delete($product->thumbnail);
                }
                $data['thumbnail'] = app(ProductMediaService::class)->storeThumbnail($request->file('thumbnail'));
            }

            \Log::info('Updating product with data:', $data);

            // Update product
            $product->update($data);

            // Sync relationships
            $this->syncUnits($product, $request);
            $this->syncImages($product, $request);
            $this->syncAttributesAndVariations($product, $request, true);

            \Log::info('Product updated successfully', ['product_id' => $product->id]);

            return response()->json([
                'success' => true,
                'message' => 'Product updated successfully'
            ]);

        } catch (\Exception $e) {
            \Log::error('Product update error: ' . $e->getMessage(), [
                'product_id' => $product->id,
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update product: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update single flag via AJAX (is_new, is_trending, is_top_rated)
     * PATCH /web/products/{product}/flags
     */
    public function updateFlags(Request $request, Product $product)
    {
        try {
            $validated = $request->validate([
                'flag'  => 'required|string|in:is_new,is_trending,is_top_rated',
                'value' => 'required|boolean',
            ]);

            // Update the flag
            $product->update([
                $validated['flag'] => $validated['value']
            ]);

            $flagName = str_replace('_', ' ', $validated['flag']);
            $status = $validated['value'] ? 'enabled' : 'disabled';

            return response()->json([
                'success' => true,
                'message' => ucfirst($flagName) . ' flag ' . $status . ' successfully',
                'data' => [
                    'flag' => $validated['flag'],
                    'value' => $validated['value']
                ]
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Flag update error: ' . $e->getMessage(), [
                'product_id' => $product->id,
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to update flag: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Bulk Update Flags
     * POST /web/products/bulk-flags
     */
    public function bulkUpdateFlags(Request $request)
    {
        try {
            $validated = $request->validate([
                'product_ids' => 'required|array|min:1',
                'product_ids.*' => 'exists:products,id',
                'flag'        => 'required|string|in:is_new,is_trending,is_top_rated',
                'value'       => 'required|boolean',
            ]);

            $updated = Product::whereIn('id', $validated['product_ids'])
                              ->update([$validated['flag'] => $validated['value']]);

            $flagName = str_replace('_', ' ', $validated['flag']);
            $status = $validated['value'] ? 'enabled' : 'disabled';

            return response()->json([
                'success' => true,
                'message' => "{$updated} product(s) updated: " . ucfirst($flagName) . " flag {$status}",
                'updated_count' => $updated
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Bulk flag update error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to update flags: ' . $e->getMessage()
            ], 500);
        }
    }

    private function generateMainBarcode($sku)
    {
        $random = strtoupper(substr(md5(microtime()), 0, 8));
        return substr("{$sku}-{$random}", 0, 20);
    }

    private function syncUnits($product, $request)
    {
        $product->units()->detach();

        // Always attach primary unit
        if ($request->primary_unit_id) {
            $product->units()->attach($request->primary_unit_id, ['quantity_per_unit' => 1]);
        }

        // Attach additional units
        if ($request->has('units') && is_array($request->units)) {
            foreach ($request->units as $u) {
                if (!empty($u['unit_id']) && !empty($u['quantity_per_unit']) && $u['unit_id'] != $request->primary_unit_id) {
                    $product->units()->attach($u['unit_id'], ['quantity_per_unit' => (float) $u['quantity_per_unit']]);
                }
            }
        }
    }

    private function syncImages($product, $request)
    {
        if ($request->hasFile('images')) {
            $media = app(ProductMediaService::class);
            foreach ($request->file('images') as $image) {
                if ($image && $image->isValid()) {
                    $media->storePhoto($product, $image);
                }
            }
        }
    }

    /**
     * Saves the product's options (attributes) and variations.
     *
     *  - Attribute values are split on commas only, so "Navy Blue, Wine Red"
     *    stays two values (it used to split on spaces too → four values).
     *  - Attributes are linked to the Attribute Library by name, which gives
     *    the app the display type (colour swatches, size boxes …).
     *  - variations[i][add_stock] records opening/added stock for that
     *    variation in the stock ledger at the default location.
     */
    private function syncAttributesAndVariations($product, $request, $isUpdate = false)
    {
        $product->attributes()->delete();

        // Only delete variations if we're not updating or if we want to refresh them
        // For update, we'll handle variations differently to keep existing images
        if (!$isUpdate) {
            $product->variations()->delete();
        }

        $library = Variant::lookup();

        if ($request->has('attributes') && is_array($request->input('attributes'))) {
            $order = 0;
            foreach ($request->input('attributes') as $attr) {
                $name        = trim($attr['name'] ?? '');
                $valuesInput = $attr['values'] ?? '';
                $values = is_array($valuesInput)
                    ? $valuesInput
                    : explode(',', (string) $valuesInput);
                $values = array_values(array_unique(array_filter(array_map('trim', $values), fn ($v) => $v !== '')));

                if ($name && $values) {
                    $lib = $library[mb_strtolower($name)] ?? null;
                    $product->attributes()->create([
                        'name'         => $name,
                        'values'       => $values,
                        'variant_id'   => $lib['id'] ?? null,
                        'display_type' => $attr['display_type'] ?? ($lib['display_type'] ?? null),
                        'sort_order'   => $order++,
                    ]);
                }
            }
        }

        if ($request->product_type === 'variable' && $request->has('variations') && is_array($request->variations)) {
            // For update, we need to handle existing variations
            $existingVariationIds = $isUpdate ? $product->variations()->pluck('id')->toArray() : [];
            $updatedVariationIds  = [];
            $stockToAdd           = [];   // variation id => qty

            foreach ($request->variations as $index => $var) {
                $imagePath = null;

                // hasFile() (not "instanceof UploadedFile"): an empty file input
                // still submits an invalid UploadedFile, which used to wipe the
                // existing image on every update.
                if ($request->hasFile("variations.{$index}.image")) {
                    $imagePath = app(ProductMediaService::class)
                        ->optimise($request->file("variations.{$index}.image"), 'product/variations', false, 1000)[0];
                }
                // For updates, keep existing image if no new (valid) one was uploaded
                elseif ($isUpdate && isset($var['existing_image']) && !empty($var['existing_image'])) {
                    $imagePath = $var['existing_image'];
                }

                $attributes = [];
                if (isset($var['attributes']) && is_array($var['attributes'])) {
                    foreach ($var['attributes'] as $key => $value) {
                        if ($value !== null && $value !== '') $attributes[$key] = $value;
                    }
                }

                // Generate barcode if not provided
                $barcode = $var['barcode'] ?? null;
                if (!$barcode) {
                    $baseSku     = $product->sku ?? 'PROD';
                    $attrString  = collect($attributes)->values()->join('-');
                    $attrString  = Str::upper($attrString);
                    $attrString  = Str::replace(' ', '', $attrString);
                    $random      = Str::upper(substr(md5(microtime()), 0, 6));
                    $barcode     = substr("{$baseSku}-{$attrString}-{$random}", 0, 20);
                }

                $payload = [
                    'sku'        => $var['sku'] ?? null,
                    'barcode'    => $barcode,
                    'price'      => $var['price'] ?? 0,
                    'cost_price' => $var['cost_price'] ?? null,
                    'sale_price' => $var['sale_price'] ?? null,
                    'image'      => $imagePath,
                    'attributes' => $attributes,
                ];

                $variation = null;
                if ($isUpdate && !empty($var['id'])) {
                    $variation = $product->variations()->find($var['id']);
                    if ($variation) {
                        // Delete old image only if a genuinely new, valid image was uploaded
                        if ($request->hasFile("variations.{$index}.image") && $variation->image) {
                            Storage::disk('public')->delete($variation->image);
                        }
                        $variation->update($payload);
                    }
                }
                // New row — or an id was submitted for a variation that no longer
                // exists (e.g. re-generated rows): create it fresh so nothing is lost.
                if (!$variation) {
                    $variation = $product->variations()->create($payload);
                }
                $updatedVariationIds[] = $variation->id;

                $add = (int) ($var['add_stock'] ?? 0);
                if ($add > 0) {
                    $stockToAdd[$variation->id] = ($stockToAdd[$variation->id] ?? 0) + $add;
                }
            }

            // For update, delete variations that were removed
            if ($isUpdate) {
                $variationsToDelete = array_diff($existingVariationIds, $updatedVariationIds);
                if (!empty($variationsToDelete)) {
                    $variationsToDeleteModels = $product->variations()->whereIn('id', $variationsToDelete)->get();
                    foreach ($variationsToDeleteModels as $var) {
                        if ($var->image) {
                            Storage::disk('public')->delete($var->image);
                        }
                        $var->delete();
                    }
                }
            }

            if ($stockToAdd) {
                $this->recordVariationStock($product, $stockToAdd);
            }
        }

        Cache::forget("api_product_detail_{$product->id}");
    }

    /**
     * Adds stock-in entries to the ledger for the given variations at the
     * default stock location (same ledger the Inventory module uses, so the
     * product's total stock trigger keeps working).
     *
     * @param array<int,int> $quantities variation id => quantity to add
     */
    private function recordVariationStock($product, array $quantities): void
    {
        $location = StockLocation::getDefault() ?? StockLocation::query()->orderBy('id')->first();
        if (!$location) {
            Log::warning('Variation stock not recorded: no stock location exists', ['product_id' => $product->id]);
            return;
        }

        DB::transaction(function () use ($product, $quantities, $location) {
            foreach ($quantities as $variationId => $qty) {
                $current = (int) Stock::where('product_id', $product->id)
                    ->where('product_variant_id', $variationId)
                    ->selectRaw('COALESCE(SUM(CASE
                        WHEN type IN ("in", "adjustment", "transfer_in", "return") THEN quantity
                        WHEN type IN ("out", "damage", "transfer") THEN -quantity
                        ELSE 0 END), 0) as qty')
                    ->value('qty');

                Stock::create([
                    'product_id'         => $product->id,
                    'product_variant_id' => $variationId,
                    'stock_location_id'  => $location->id,
                    'user_id'            => auth()->id(),
                    'type'               => Stock::TYPE_IN,
                    'quantity'           => $qty,
                    'previous_quantity'  => $current,
                    'new_quantity'       => $current + $qty,
                    'unit_cost'          => null,
                    'reference_number'   => 'PF-' . strtoupper(Str::random(10)),
                    'reference_type'     => Stock::REFERENCE_PURCHASE,
                    'notes'              => 'Added from the product form',
                    'transaction_date'   => now(),
                ]);
            }
        });
    }

    public function destroy($id)
    {
        try {
            $product = Product::findOrFail($id);

            if ($product->thumbnail) Storage::disk('public')->delete($product->thumbnail);
            foreach ($product->images    as $img) Storage::disk('public')->delete($img->image_path);
            foreach ($product->variations as $v)   if ($v->image) Storage::disk('public')->delete($v->image);

            $product->images()->delete();
            $product->attributes()->delete();
            $product->variations()->delete();
            $product->units()->detach();
            $product->delete();

            return response()->json(['success' => true, 'message' => 'Product deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete product: ' . $e->getMessage()], 500);
        }
    }

    public function deleteImage($id, $imageId)
    {
        try {
            $product = Product::findOrFail($id);
            $image   = $product->images()->findOrFail($imageId);
            Storage::disk('public')->delete($image->image_path);
            $image->delete();
            return response()->json(['success' => true, 'message' => 'Image deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to delete image'], 500);
        }
    }

    public function show($id)
    {
        $product = Product::with([
            'brand', 'category', 'images', 'units',
            'reviews.user',
            'reviews' => fn($q) => $q->with(['user' => fn($q) => $q->select('id', 'first_name', 'last_name', 'profile_image')])->latest(),
        ])
        ->withCount(['variations', 'reviews', 'orderItems as order_items_count'])
        ->findOrFail($id);

        $totalSold      = $product->orderItems()->sum('quantity');
        $averageRating  = $product->reviews->avg('rating') ?? 0;
        $ratingBreakdown = [
            '5' => $product->reviews->where('rating', 5)->count(),
            '4' => $product->reviews->where('rating', 4)->count(),
            '3' => $product->reviews->where('rating', 3)->count(),
            '2' => $product->reviews->where('rating', 2)->count(),
            '1' => $product->reviews->where('rating', 1)->count(),
        ];
        $price     = $product->sale_price ?? $product->price;
        $revenue   = $totalSold * $price;
        $pagetitle = $product->title . ' - Product Details';

        // Real stock per variation from the ledger (one grouped query). The old
        // page read $variation->stock, a column removed in Jan 2026, so every
        // option showed 0.
        $product->load('variations');
        $variationStock = Stock::where('product_id', $product->id)
            ->whereNotNull('product_variant_id')
            ->selectRaw('product_variant_id, SUM(CASE
                    WHEN type IN ("in", "adjustment", "transfer_in", "return") THEN quantity
                    WHEN type IN ("out", "damage", "transfer") THEN -quantity
                    ELSE 0 END) as qty')
            ->groupBy('product_variant_id')
            ->pluck('qty', 'product_variant_id')
            ->map(fn ($q) => max(0, (int) $q));
        $stockLocations  = StockLocation::query()->orderByDesc('is_default')->orderBy('name')->get(['id', 'name', 'is_default']);

        return view('products.show', compact('product', 'pagetitle', 'averageRating', 'ratingBreakdown', 'revenue', 'totalSold', 'variationStock', 'stockLocations'));
    }

    /**
     * PATCH /web/products/{product}/variations/{variation}
     * Update one option's SKU / prices and (optionally) add or remove stock.
     * stock_change > 0 adds, < 0 removes, at location_id (default location if empty).
     */
    public function updateVariation(Request $request, Product $product, ProductVariation $variation)
    {
        abort_unless((int) $variation->product_id === (int) $product->id, 404);

        $data = $request->validate([
            'sku'          => 'nullable|string|max:100',
            'price'        => 'required|numeric|min:0',
            'sale_price'   => 'nullable|numeric|min:0',
            'cost_price'   => 'nullable|numeric|min:0',
            'stock_change' => 'nullable|integer|between:-1000000,1000000',
            'location_id'  => 'nullable|exists:stock_locations,id',
            'note'         => 'nullable|string|max:255',
        ]);

        $sale = isset($data['sale_price']) && $data['sale_price'] !== '' && (float) $data['sale_price'] > 0 ? (float) $data['sale_price'] : null;
        if ($sale !== null && $sale >= (float) $data['price']) {
            return response()->json(['success' => false, 'message' => 'Sale price must be lower than the price.'], 422);
        }

        $change = (int) ($data['stock_change'] ?? 0);

        try {
            DB::transaction(function () use ($data, $sale, $change, $product, $variation) {
                $variation->update([
                    'sku'        => $data['sku'] ?? $variation->sku,
                    'price'      => $data['price'],
                    'sale_price' => $sale,
                    'cost_price' => $data['cost_price'] ?? null,
                ]);

                if ($change !== 0) {
                    $location = !empty($data['location_id'])
                        ? StockLocation::findOrFail($data['location_id'])
                        : (StockLocation::getDefault() ?? StockLocation::query()->orderBy('id')->firstOrFail());

                    $current = (int) $location->getProductStock($product->id, $variation->id);
                    if ($change < 0 && $current < abs($change)) {
                        throw new \RuntimeException("Only {$current} in stock at {$location->name}, so you can't remove " . abs($change) . '.');
                    }

                    Stock::create([
                        'product_id'         => $product->id,
                        'product_variant_id' => $variation->id,
                        'stock_location_id'  => $location->id,
                        'user_id'            => auth()->id(),
                        'type'               => $change > 0 ? Stock::TYPE_IN : Stock::TYPE_OUT,
                        'quantity'           => abs($change),
                        'previous_quantity'  => $current,
                        'new_quantity'       => $current + $change,
                        'unit_cost'          => $data['cost_price'] ?? null,
                        'reference_number'   => 'PV-' . strtoupper(Str::random(10)),
                        'reference_type'     => Stock::REFERENCE_ADJUSTMENT,
                        'adjustment_reason'  => $data['note'] ?? 'Updated on the product page',
                        'transaction_date'   => now(),
                    ]);
                }
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        Cache::forget("api_product_detail_{$product->id}");

        $variationTotal = max(0, (int) Stock::where('product_id', $product->id)
            ->where('product_variant_id', $variation->id)
            ->selectRaw('COALESCE(SUM(CASE
                WHEN type IN ("in", "adjustment", "transfer_in", "return") THEN quantity
                WHEN type IN ("out", "damage", "transfer") THEN -quantity
                ELSE 0 END), 0) as qty')
            ->value('qty'));

        return response()->json([
            'success'         => true,
            'message'         => $change ? 'Saved, and stock ' . ($change > 0 ? 'added' : 'removed') . '.' : 'Saved.',
            'variation_stock' => $variationTotal,
            'product_stock'   => (int) $product->fresh()->stock,
        ]);
    }

    public function storeReview(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $request->validate([
            'rating'    => 'required|numeric|min:1|max:5',
            'comment'   => 'required|string|max:1000',
            'user_name' => 'nullable|string|max:255',
        ]);

        $review = ProductReview::create([
            'product_id' => $product->id,
            'user_id'    => auth()->id() ?? null,
            'rating'     => $request->rating,
            'comment'    => $request->comment,
            'user_name'  => $request->user_name ?? (auth()->user()?->name ?? 'Anonymous'),
        ]);

        return response()->json(['success' => true, 'message' => 'Review added successfully', 'review' => $review]);
    }

    public function search(Request $request)
    {
        $query       = $request->q;
        $defaultUnit = Unit::where('is_default', true)->first();

        if (!$defaultUnit) {
            $defaultUnit = Unit::create(['name' => 'Piece', 'short_name' => 'pc', 'is_default' => true, 'is_active' => true]);
        }

        $products = Product::with('units')
            ->where(function ($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('sku', 'like', "%{$query}%")
                  ->orWhere('barcode', 'like', "%{$query}%");
            })
            ->limit(10)->get()
            ->map(function ($product) use ($defaultUnit) {
                if ($product->units->isEmpty()) {
                    $product->units()->attach($defaultUnit->id, ['quantity_per_unit' => 1]);
                    $product->load('units');
                }
                $primaryUnit = $product->units->first();
                return [
                    'id'              => $product->id,
                    'title'           => $product->title,
                    'sku'             => $product->sku,
                    'barcode'         => $product->barcode,
                    'price'           => $product->price,
                    'cost_price'      => $product->cost_price,
                    'thumbnail'       => $product->thumbnail ? asset('storage/' . $product->thumbnail) : null,
                    'current_stock'   => $product->current_stock,
                    'primary_unit_id' => $primaryUnit->id,
                    'primary_unit'    => $primaryUnit->name,
                ];
            });

        return response()->json($products);
    }

    public function inventoryLog($id)
    {
        try {
            $product = Product::findOrFail($id);
            $logs    = $product->inventoryLogs()->with('user:id,name,email')->latest()->get()
                ->map(function ($log) {
                    return [
                        'id'                 => $log->id,
                        'type'               => $log->type,
                        'quantity'           => $log->quantity,
                        'previous_stock'     => $log->previous_stock,
                        'new_stock'          => $log->new_stock,
                        'reference'          => $log->reference,
                        'notes'              => $log->notes,
                        'user_name'          => $log->user ? $log->user->name : 'System',
                        'created_at'         => $log->created_at->toDateTimeString(),
                        'formatted_date'     => $log->created_at->format('M d, Y h:i A'),
                        'formatted_quantity' => $log->formatted_quantity,
                        'type_name'          => $log->type_name,
                        'type_class'         => $log->type_class,
                    ];
                });
            return response()->json($logs);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to load inventory data: ' . $e->getMessage()], 500);
        }
    }

    public function template()
    {
        $headers  = ['title','sku','barcode','price','cost_price','sale_price','description','brand_id','category_id','is_featured','is_new','is_trending','is_top_rated','primary_unit_id'];
        $callback = function () use ($headers) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headers);
            fclose($file);
        };
        return response()->stream($callback, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="product_import_template.csv"',
        ]);
    }

    public function realtimeStock()
    {
        return response()->json(Product::select('id', 'stock')->get());
    }

    public function import(Request $request)
    {
        $request->validate(['file' => 'required|mimes:csv,txt']);
        Excel::import(new ProductsImport, $request->file('file'));
        return response()->json(['message' => 'Import completed']);
    }

    public function export()
    {
        return Excel::download(new ProductsExport, 'products_' . now()->format('Y-m-d_His') . '.csv');
    }

    public function bulkUpdate(Request $request)
    {
        $ids  = explode(',', $request->product_ids);
        $data = array_filter($request->only(['price', 'cost_price', 'sale_price', 'is_featured', 'category_id']));
        Product::whereIn('id', $ids)->update($data);
        return response()->json(['message' => 'Bulk update completed']);
    }

    public function getUnits()
    {
        return response()->json(Unit::orderBy('name')->get());
    }

    // ── Lightning Deals — Admin CRUD ─────────────────────────────────────────

    public function lightningDealsIndex(Request $request)
    {
        $pagetitle = 'Lightning Deals';

        $availableProducts = Product::whereDoesntHave('lightningDeal')
            ->select('id', 'title', 'sku', 'price', 'stock', 'thumbnail')
            ->orderBy('title')
            ->get();

        // Products already on a deal (needed so "Edit" can show the product card)
        $dealProducts = Product::whereHas('lightningDeal')
            ->select('id', 'title', 'sku', 'price', 'stock', 'thumbnail')
            ->get();

        $dealStats = [
            'total'    => LightningDeal::count(),
            'active'   => LightningDeal::where('is_active', true)->count(),
            'inactive' => LightningDeal::where('is_active', false)->count(),
        ];

        return view('products.lightning-deals', compact('availableProducts', 'dealProducts', 'dealStats', 'pagetitle'));
    }

    /** Yajra DataTable endpoint for lightning deals. */
    public function lightningDealsData(Request $request)
    {
        $query = LightningDeal::query()
            ->leftJoin('products', 'products.id', '=', 'lightning_deals.product_id')
            ->select('lightning_deals.*', 'products.title as product_title', 'products.sku as product_sku',
                     'products.price as product_price', 'products.thumbnail as product_thumbnail')
            ->with('product:id,title,sku,thumbnail,price,stock')
            ->when($request->status === 'active', fn ($q) => $q->where('lightning_deals.is_active', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('lightning_deals.is_active', false))
            ->when($request->status === 'expired', fn ($q) => $q->whereNotNull('lightning_deals.ends_at')->where('lightning_deals.ends_at', '<', now()));

        return DataTables::eloquent($query)
            ->setRowAttr(['data-deal-id' => fn ($d) => $d->id])
            ->editColumn('sort_order', fn ($d) => '<span class="text-muted small">' . (int) $d->sort_order . '</span>')
            ->addColumn('product', function ($d) {
                $img = $d->product_thumbnail
                    ? '<img src="' . e(asset('storage/' . $d->product_thumbnail)) . '" class="gz-thumb" alt="">'
                    : '<span class="gz-thumb d-inline-flex align-items-center justify-content-center"><i class="bi bi-image text-muted"></i></span>';
                return '<div class="d-flex align-items-center gap-2">' . $img . '<div>'
                    . '<div class="small fw-semibold">' . e(Str::limit($d->product_title ?? 'Unknown', 38)) . '</div>'
                    . '<small class="text-muted">SKU: ' . e($d->product_sku ?? '-') . ' · Original: ₦' . number_format($d->product_price ?? 0, 0) . '</small></div></div>';
            })
            ->editColumn('discount_percentage', fn ($d) => '<span class="badge bg-danger px-2 py-1">-' . e($d->discount_percentage) . '%</span>')
            ->addColumn('deal_price', fn ($d) => '<span class="fw-semibold text-success">₦' . number_format(($d->product_price ?? 0) * (1 - $d->discount_percentage / 100), 0) . '</span>')
            ->addColumn('stock_left', function ($d) {
                $s = $d->stock_left;
                if ($s > 10) return '<span class="badge bg-success-subtle text-success">' . $s . '</span>';
                if ($s > 0)  return '<span class="badge bg-warning-subtle text-warning">' . $s . ' low</span>';
                return '<span class="badge bg-danger-subtle text-danger">Sold out</span>';
            })
            ->editColumn('ends_at', function ($d) {
                if (!$d->ends_at) {
                    return '<span class="text-muted small">No end date</span>';
                }
                $expired = $d->ends_at->isPast();
                return '<span class="small ' . ($expired ? 'text-danger' : 'text-muted') . '"><i class="bi bi-clock me-1"></i>' . $d->ends_at->format('M d, Y H:i')
                    . ($expired ? ' <span class="badge bg-danger-subtle text-danger ms-1">Expired</span>' : '') . '</span>';
            })
            ->editColumn('is_active', fn ($d) => '<div class="form-check form-switch d-flex justify-content-center mb-0"><input class="form-check-input toggle-deal" type="checkbox" data-id="' . $d->id . '"' . ($d->is_active ? ' checked' : '') . '></div>')
            ->addColumn('action', function ($d) {
                $data = base64_encode(json_encode([
                    'product_id'          => $d->product_id,
                    'product_title'       => $d->product_title,
                    'product_price'       => $d->product_price,
                    'product_thumb'       => $d->product_thumbnail ? asset('storage/' . $d->product_thumbnail) : '',
                    'product_sku'         => $d->product_sku,
                    'discount_percentage' => $d->discount_percentage,
                    'stock_limit'         => $d->stock_limit,
                    'starts_at'           => $d->starts_at?->format('Y-m-d\TH:i'),
                    'ends_at'             => $d->ends_at?->format('Y-m-d\TH:i'),
                    'is_active'           => $d->is_active,
                    'sort_order'          => $d->sort_order,
                ]));
                return '<div class="d-flex justify-content-center gap-1">'
                    . '<button class="btn btn-sm btn-soft-primary edit-deal-btn" title="Edit" data-deal="' . e($data) . '"><i class="bi bi-pencil"></i></button>'
                    . '<button class="btn btn-sm btn-soft-danger delete-deal-btn" title="Delete" data-id="' . $d->id . '"><i class="bi bi-trash"></i></button></div>';
            })
            ->filterColumn('product', fn ($q, $k) => $q->where(fn ($w) => $w->where('products.title', 'like', "%{$k}%")->orWhere('products.sku', 'like', "%{$k}%")))
            ->orderColumn('product', 'products.title $1')
            ->rawColumns(['sort_order', 'product', 'discount_percentage', 'deal_price', 'stock_limit', 'stock_left', 'ends_at', 'is_active', 'action'])
            ->toJson();
    }

    public function lightningDealStore(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'product_id'          => 'required|exists:products,id',
            'discount_percentage' => 'required|integer|min:1|max:99',
            'stock_limit'         => 'nullable|integer|min:1',
            'starts_at'           => 'nullable|date',
            'ends_at'             => 'nullable|date|after:starts_at',
            'is_active'           => 'nullable|boolean',
            'sort_order'          => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $isNewDeal = !LightningDeal::where('product_id', $request->product_id)->exists();

            $deal = LightningDeal::updateOrCreate(
                ['product_id' => $request->product_id],
                [
                    'discount_percentage' => $request->discount_percentage,
                    'stock_limit'         => $request->stock_limit ?: null,
                    'starts_at'           => $request->starts_at  ?: null,
                    'ends_at'             => $request->ends_at    ?: null,
                    'is_active'           => $request->boolean('is_active', true),
                    'sort_order'          => $request->input('sort_order', 0),
                ]
            );

            $notifyResult = ['sent' => 0, 'failed' => 0, 'skipped' => true];

            if ($isNewDeal && $deal->is_active) {
                $product = Product::find($request->product_id);

                if ($product) {
                    $originalPrice   = (float) $product->price;
                    $discountedPrice = round($originalPrice * (1 - $deal->discount_percentage / 100), 2);
                    $thumbnail       = $product->thumbnail
                        ? url(Storage::url(preg_replace('/^storage\//', '', $product->thumbnail)))
                        : null;

                    try {
                        $notifier     = app(LightningDealNotificationService::class);
                        $notifyResult = $notifier->notifyNewDeals([[
                            'deal_id'             => $deal->id,
                            'product_id'          => $product->id,
                            'title'               => $product->title,
                            'discounted_price'    => $discountedPrice,
                            'discount_percentage' => $deal->discount_percentage,
                            'thumbnail'           => $thumbnail,
                        ]]);

                        Log::info('Lightning deal notification sent', [
                            'deal_id'    => $deal->id,
                            'product_id' => $product->id,
                            'sent'       => $notifyResult['sent'],
                            'failed'     => $notifyResult['failed'],
                        ]);
                    } catch (\Exception $notifEx) {
                        Log::error('Lightning deal notification failed', [
                            'deal_id' => $deal->id,
                            'error'   => $notifEx->getMessage(),
                        ]);
                        $notifyResult = ['sent' => 0, 'failed' => 0, 'error' => $notifEx->getMessage()];
                    }
                }
            }

            return response()->json([
                'success'      => true,
                'message'      => 'Lightning deal saved successfully',
                'data'         => $deal,
                'notification' => $notifyResult,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to save deal: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function lightningDealToggle($id)
    {
        try {
            $deal = LightningDeal::findOrFail($id);
            $deal->update(['is_active' => !$deal->is_active]);

            return response()->json([
                'success'   => true,
                'is_active' => $deal->is_active,
                'message'   => $deal->is_active ? 'Deal activated' : 'Deal deactivated',
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function lightningDealDestroy($id)
    {
        try {
            LightningDeal::findOrFail($id)->delete();
            return response()->json(['success' => true, 'message' => 'Lightning deal removed']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
