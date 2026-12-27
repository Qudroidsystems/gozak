@extends('layouts.master')

@section('title', 'Products Management')

@section('content')
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            {{-- ─── Page Title ─────────────────────────────────────────────────────── --}}
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0">{{ $pagetitle ?? 'Product Management' }}</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb m-0">
                                <li class="breadcrumb-item"><a href="javascript:void(0)">Ecommerce</a></li>
                                <li class="breadcrumb-item active">Products</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ─── Analytics Cards ────────────────────────────────────────────────── --}}
            <div class="row">
                <div class="col-xl-3 col-md-6">
                    <div class="card card-animate bg-primary-subtle border-0">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <p class="text-uppercase fw-medium text-primary mb-0">Total Products</p>
                                    <h4 class="fs-22 fw-semibold mb-0">{{ number_format($analytics['total_products'] ?? 0) }}</h4>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-primary rounded-circle fs-3">
                                        <i class="bi bi-box-seam"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card card-animate bg-success-subtle border-0">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <p class="text-uppercase fw-medium text-success mb-0">Total Revenue</p>
                                    <h4 class="fs-22 fw-semibold mb-0">₦{{ number_format($analytics['total_revenue'] ?? 0, 2) }}</h4>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-success rounded-circle fs-3">
                                        <i class="bi bi-currency-dollar"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card card-animate bg-info-subtle border-0">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <p class="text-uppercase fw-medium text-info mb-0">Total Cost Value</p>
                                    <h4 class="fs-22 fw-semibold mb-0">₦{{ number_format($analytics['total_cost_value'] ?? 0, 2) }}</h4>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title bg-info rounded-circle fs-3">
                                        <i class="bi bi-cash-stack"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card card-animate {{ ($analytics['low_stock_count'] ?? 0) > 0 ? 'bg-danger-subtle' : 'bg-warning-subtle' }} border-0">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <p class="text-uppercase fw-medium {{ ($analytics['low_stock_count'] ?? 0) > 0 ? 'text-danger' : 'text-warning' }} mb-0">Low Stock Alert</p>
                                    <h4 class="fs-22 fw-semibold mb-0 {{ ($analytics['low_stock_count'] ?? 0) > 0 ? 'text-danger' : 'text-warning' }}">{{ $analytics['low_stock_count'] ?? 0 }}</h4>
                                </div>
                                <div class="avatar-sm flex-shrink-0">
                                    <span class="avatar-title {{ ($analytics['low_stock_count'] ?? 0) > 0 ? 'bg-danger' : 'bg-warning' }} rounded-circle fs-3">
                                        <i class="bi bi-exclamation-triangle-fill text-white"></i>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ─── Filter Flag Summary Cards ───────────────────────────────── --}}
            <div class="row mt-3">
                <div class="col-xl-3 col-md-6">
                    <div class="card card-animate bg-success-subtle border-0">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="avatar-title bg-success rounded-circle fs-4" style="width:40px;height:40px;">
                                    <i class="bi bi-stars"></i>
                                </span>
                                <div>
                                    <p class="text-uppercase fw-medium text-success mb-0" style="font-size:11px;">New Products</p>
                                    <h5 class="fw-semibold mb-0">{{ \App\Models\Product::where('is_new', true)->count() }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card card-animate bg-danger-subtle border-0">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="avatar-title bg-danger rounded-circle fs-4" style="width:40px;height:40px;">
                                    <i class="bi bi-fire"></i>
                                </span>
                                <div>
                                    <p class="text-uppercase fw-medium text-danger mb-0" style="font-size:11px;">Trending</p>
                                    <h5 class="fw-semibold mb-0">{{ \App\Models\Product::where('is_trending', true)->count() }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card card-animate bg-warning-subtle border-0">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="avatar-title bg-warning rounded-circle fs-4" style="width:40px;height:40px;">
                                    <i class="bi bi-star-fill"></i>
                                </span>
                                <div>
                                    <p class="text-uppercase fw-medium text-warning mb-0" style="font-size:11px;">Top Rated</p>
                                    <h5 class="fw-semibold mb-0">{{ \App\Models\Product::where('is_top_rated', true)->count() }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-md-6">
                    <div class="card card-animate bg-primary-subtle border-0">
                        <div class="card-body py-3">
                            <div class="d-flex align-items-center gap-3">
                                <span class="avatar-title bg-primary rounded-circle fs-4" style="width:40px;height:40px;">
                                    <i class="bi bi-tag-fill"></i>
                                </span>
                                <div>
                                    <p class="text-uppercase fw-medium text-primary mb-0" style="font-size:11px;">On Sale</p>
                                    <h5 class="fw-semibold mb-0">{{ \App\Models\Product::whereNotNull('sale_price')->where('sale_price', '>', 0)->whereColumn('sale_price', '<', 'price')->count() }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ─── Product photos: how many have images uploaded ───────────────── --}}
            @php $img = $imageStats; @endphp
            <div class="card mt-3 border-0" id="photoStats">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                        <div>
                            <h5 class="mb-0"><i class="bi bi-images me-1"></i>Product photos</h5>
                            <small class="text-muted">A product counts as having photos when it has a cover photo or at least one gallery photo.</small>
                        </div>
                        <div class="text-end">
                            <span class="fs-22 fw-semibold {{ $img['coverage'] >= 90 ? 'text-success' : ($img['coverage'] >= 60 ? 'text-warning' : 'text-danger') }}">{{ $img['coverage'] }}%</span>
                            <small class="d-block text-muted">of products have photos</small>
                        </div>
                    </div>
                    <div class="progress mb-3" style="height:8px" role="progressbar" aria-valuenow="{{ $img['coverage'] }}" aria-valuemin="0" aria-valuemax="100">
                        <div class="progress-bar bg-success" style="width: {{ $img['coverage'] }}%"></div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6 col-lg">
                            <button type="button" class="btn w-100 text-start bg-success-subtle border-0 py-2" data-image-filter="with">
                                <small class="text-success text-uppercase fw-medium d-block" style="font-size:11px">With photos</small>
                                <span class="fs-5 fw-semibold">{{ number_format($img['with_photos']) }}</span>
                                <small class="text-muted"> / {{ number_format($img['total']) }}</small>
                            </button>
                        </div>
                        <div class="col-6 col-lg">
                            <button type="button" class="btn w-100 text-start bg-danger-subtle border-0 py-2" data-image-filter="without">
                                <small class="text-danger text-uppercase fw-medium d-block" style="font-size:11px">No photos yet</small>
                                <span class="fs-5 fw-semibold">{{ number_format($img['missing']) }}</span>
                                <small class="text-muted"> need uploading</small>
                            </button>
                        </div>
                        <div class="col-6 col-lg">
                            <button type="button" class="btn w-100 text-start bg-info-subtle border-0 py-2" data-image-filter="gallery">
                                <small class="text-info text-uppercase fw-medium d-block" style="font-size:11px">With gallery photos</small>
                                <span class="fs-5 fw-semibold">{{ number_format($img['with_gallery']) }}</span>
                            </button>
                        </div>
                        <div class="col-6 col-lg">
                            <button type="button" class="btn w-100 text-start bg-warning-subtle border-0 py-2" data-image-filter="cover_only">
                                <small class="text-warning text-uppercase fw-medium d-block" style="font-size:11px">Cover photo only</small>
                                <span class="fs-5 fw-semibold">{{ number_format($img['cover_only']) }}</span>
                                <small class="text-muted"> no gallery</small>
                            </button>
                        </div>
                        <div class="col-6 col-lg">
                            <button type="button" class="btn w-100 text-start bg-primary-subtle border-0 py-2" data-image-filter="video">
                                <small class="text-primary text-uppercase fw-medium d-block" style="font-size:11px">With a video</small>
                                <span class="fs-5 fw-semibold">{{ number_format($img['with_video']) }}</span>
                            </button>
                        </div>
                    </div>

                    @if(!empty($img['by_category']))
                        <details class="mt-3">
                            <summary class="fw-semibold" style="cursor:pointer">Categories with the most products still missing photos</summary>
                            <div class="table-responsive mt-2">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>Category</th><th class="text-end">Without photos</th><th class="text-end">Products</th><th style="width:30%">Done</th><th></th></tr></thead>
                                    <tbody>
                                        @foreach($img['by_category'] as $c)
                                            @php $done = $c['total'] > 0 ? round(($c['total'] - $c['missing']) / $c['total'] * 100) : 0; @endphp
                                            <tr>
                                                <td>{{ $c['name'] }}</td>
                                                <td class="text-end text-danger fw-semibold">{{ number_format($c['missing']) }}</td>
                                                <td class="text-end">{{ number_format($c['total']) }}</td>
                                                <td>
                                                    <div class="progress" style="height:6px"><div class="progress-bar bg-success" style="width: {{ $done }}%"></div></div>
                                                    <small class="text-muted">{{ $done }}%</small>
                                                </td>
                                                <td class="text-end">
                                                    @if($c['id'])
                                                        <button type="button" class="btn btn-sm btn-link p-0" data-image-filter="without" data-category="{{ $c['id'] }}">Show</button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    @endif
                </div>
            </div>

            {{-- ─── Product Table (server-side DataTable) ─────────────────────────── --}}
            <x-cb.card title="Products" icon="ri-shopping-bag-3-line" :flush="true" class="mt-4">
                <x-slot:tools>
                    <div class="dropdown" id="bulkActionsDropdown" style="display: none;">
                        <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown">
                            Bulk Actions (<span id="selectedCount">0</span>)
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item flag-bulk-action" href="#" data-flag="is_new" data-value="1">Mark as New</a></li>
                            <li><a class="dropdown-item flag-bulk-action" href="#" data-flag="is_new" data-value="0">Remove New</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item flag-bulk-action" href="#" data-flag="is_trending" data-value="1">Mark as Trending</a></li>
                            <li><a class="dropdown-item flag-bulk-action" href="#" data-flag="is_trending" data-value="0">Remove Trending</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item flag-bulk-action" href="#" data-flag="is_top_rated" data-value="1">Mark as Top Rated</a></li>
                            <li><a class="dropdown-item flag-bulk-action" href="#" data-flag="is_top_rated" data-value="0">Remove Top Rated</a></li>
                            @can('Update product')
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#" id="bulkChangePrices"><i class="bi bi-cash-coin me-1"></i>Change prices…</a></li>
                                <li><a class="dropdown-item" href="#" id="bulkAddStock"><i class="bi bi-box-seam me-1"></i>Add stock…</a></li>
                            @endcan
                        </ul>
                    </div>
                    @can('Create product')
                        <button type="button" class="btn btn-sm btn-primary add-btn" data-bs-toggle="modal" data-bs-target="#showModal" onclick="resetForm()"><i class="ri-add-line me-1"></i>Add Product</button>
                    @endcan
                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#importModal">Import CSV</button>
                    <a href="{{ route('web.products.export') }}" class="btn btn-sm btn-info">Export CSV</a>
                    <a href="{{ route('lightning-deals.index') }}" class="btn btn-sm btn-warning"><i class="bi bi-lightning-fill me-1"></i>Lightning Deals</a>
                    @can('Update product')
                        <a href="{{ route('web.price-adjustments.index') }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-cash-coin me-1"></i>Bulk Price Update</a>
                        <a href="{{ route('web.stock-adjustments.index') }}" class="btn btn-sm btn-outline-success"><i class="bi bi-box-seam me-1"></i>Bulk Stock Update</a>
                    @endcan
                </x-slot:tools>

                {{-- Filters (reload the table, no page refresh) --}}
                <div class="gz-filter-bar px-3 pt-3">
                    <select class="form-select form-select-sm" id="categoryFilter" data-dt-filter="#productsTable">
                        <option value="">All Categories</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                            @foreach($cat->children ?? [] as $child)
                                <option value="{{ $child->id }}" @selected(request('category_id') == $child->id)>&nbsp;&nbsp;↳ {{ $child->name }}</option>
                            @endforeach
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm" id="brandFilter" data-dt-filter="#productsTable">
                        <option value="">All Brands</option>
                        @foreach($brands as $brand)
                            <option value="{{ $brand->id }}" @selected(request('brand_id') == $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                    <select class="form-select form-select-sm" id="stockFilter" data-dt-filter="#productsTable">
                        <option value="">Any stock</option>
                        <option value="in_stock" @selected(request('stock') == 'in_stock')>In Stock</option>
                        <option value="low_stock" @selected(request('stock') == 'low_stock')>Low Stock</option>
                        <option value="out_of_stock" @selected(request('stock') == 'out_of_stock')>Out of Stock</option>
                    </select>
                    <select class="form-select form-select-sm" id="appFilterFilter" data-dt-filter="#productsTable">
                        <option value="">Any app flag</option>
                        <option value="new" @selected(request('app_filter') == 'new')>New</option>
                        <option value="trending" @selected(request('app_filter') == 'trending')>Trending</option>
                        <option value="top_rated" @selected(request('app_filter') == 'top_rated')>Top Rated</option>
                        <option value="on_sale" @selected(request('app_filter') == 'on_sale')>On Sale</option>
                        <option value="featured" @selected(request('app_filter') == 'featured')>Featured</option>
                    </select>
                    <select class="form-select form-select-sm" id="imageFilter" data-dt-filter="#productsTable">
                        <option value="">Any photos</option>
                        <option value="with" @selected(request('image_filter') == 'with')>With photos</option>
                        <option value="without" @selected(request('image_filter') == 'without')>No photos yet</option>
                        <option value="gallery" @selected(request('image_filter') == 'gallery')>With gallery photos</option>
                        <option value="cover_only" @selected(request('image_filter') == 'cover_only')>Cover photo only</option>
                        <option value="video" @selected(request('image_filter') == 'video')>With a video</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="clearFilters" title="Clear all filters"><i class="bi bi-x-circle me-1"></i>Clear</button>
                </div>

                <div class="px-3 pb-3 gz-dt-wrap">
                    <table id="productsTable" class="table gz-dt align-middle w-100 mb-0">
                        <thead>
                            <tr>
                                <th style="width: 36px;"><input type="checkbox" id="selectAll" class="form-check-input"></th>
                                <th>Product</th>
                                <th>Barcode</th>
                                <th>Category</th>
                                <th>Cost Price</th>
                                <th>Price</th>
                                <th>Margin</th>
                                <th>Stock</th>
                                <th>Sold</th>
                                <th style="min-width:180px;">App Flags</th>
                                <th>Featured</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="productTableBody"></tbody>
                    </table>
                </div>
            </x-cb.card>

            {{-- ─── Import Modal ───────────────────────────────────────────────────── --}}
            <div class="modal fade" id="importModal" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <form action="{{ route('web.products.import') }}" method="POST" enctype="multipart/form-data">
                            @csrf
                            <div class="modal-header">
                                <h5 class="modal-title">Import Products</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <div class="mb-3">
                                    <label class="form-label">CSV File</label>
                                    <input type="file" name="file" class="form-control" accept=".csv" required>
                                </div>
                                <div class="alert alert-info">
                                    <i class="bi bi-info-circle me-2"></i>
                                    Download the <a href="{{ route('web.products.template') }}" class="alert-link">template file</a> for correct formatting.
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary">Import</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            {{-- ─── Add / Edit Product Modal ───────────────────────────────────────── --}}
            <div class="modal fade" id="showModal" tabindex="-1" data-bs-backdrop="static">
                <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: 95%;">
                    <div class="modal-content">
                        <form id="productForm" enctype="multipart/form-data">
                            @csrf
                            <input type="hidden" name="id" id="product_id">
                            <div class="modal-header">
                                <h5 class="modal-title" id="modalTitle">Add Product</h5>
                                <a href="#" id="mediaPageLink" class="btn btn-sm btn-outline-primary ms-3 d-none" target="_blank">
                                    <i class="bi bi-images me-1"></i>Photos, video &amp; specs
                                </a>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body" style="max-height: 80vh; overflow-y: auto;">
                                <div class="row g-4">

                                    {{-- Left column --}}
                                    <div class="col-lg-8">
                                        <div class="card">
                                            <div class="card-body">
                                                <h6 class="card-title mb-3">Basic Information</h6>
                                                <div class="row g-3">
                                                    <div class="col-md-6">
                                                        <label class="form-label">Title *</label>
                                                        <input type="text" name="title" id="title" class="form-control" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">SKU *</label>
                                                        <input type="text" name="sku" id="sku" class="form-control" required>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Barcode</label>
                                                        <div class="input-group">
                                                            <input type="text" name="barcode" id="barcode" class="form-control" placeholder="Auto-generate">
                                                            <button type="button" class="btn btn-outline-secondary" id="generateBarcodeBtn"><i class="bi bi-upc-scan"></i></button>
                                                        </div>
                                                        <small class="text-muted">Leave empty to auto-generate</small>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <label class="form-label">Product Type *</label>
                                                        <select name="product_type" id="product_type" class="form-control" required>
                                                            <option value="simple">Simple Product</option>
                                                            <option value="variable">Variable Product</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label">Cost Price</label>
                                                        <div class="input-group"><span class="input-group-text">$</span>
                                                            <input type="number" step="0.01" name="cost_price" id="cost_price" class="form-control">
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label">Price *</label>
                                                        <div class="input-group"><span class="input-group-text">$</span>
                                                            <input type="number" step="0.01" name="price" id="price" class="form-control" required>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label">Discount %</label>
                                                        <input type="number" min="0" max="100" id="discount_percent" class="form-control" placeholder="0">
                                                    </div>
                                                    <div class="col-md-4">
                                                        <label class="form-label">Sale Price</label>
                                                        <div class="input-group"><span class="input-group-text">$</span>
                                                            <input type="number" step="0.01" name="sale_price" id="sale_price" class="form-control">
                                                        </div>
                                                    </div>
                                                    <div class="col-12">
                                                        <label class="form-label">Description</label>
                                                        <textarea name="description" id="description" rows="4" class="form-control"></textarea>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div id="variationsSection" style="display:none;">
                                            <div class="card mt-4">
                                                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                                                    <h6 class="mb-0">Product Variations</h6>
                                                    <div class="d-flex gap-2">
                                                        <input type="number" min="0" max="100" id="bulk_discount" class="form-control form-control-sm d-inline w-auto" placeholder="Bulk %" style="width: 100px;">
                                                        <button type="button" class="btn btn-success btn-sm" id="applyBulkDiscount">Apply</button>
                                                    </div>
                                                </div>
                                                <div class="card-body">
                                                    <div id="attributesContainer" class="mb-4">
                                                        <div class="row g-3 align-items-end attribute-row">
                                                            <div class="col-md-4"><input type="text" class="form-control" placeholder="e.g. Color" name="attributes[0][name]"></div>
                                                            <div class="col-md-6"><input type="text" class="form-control" placeholder="Red, Blue, Green" name="attributes[0][values]"></div>
                                                            <div class="col-md-2"><button type="button" class="btn btn-danger btn-sm remove-attribute">Remove</button></div>
                                                        </div>
                                                    </div>
                                                    <small class="text-muted d-block mb-2">Separate values with commas, e.g. <code>Navy Blue, Wine Red, Black</code>.</small>
                                                    <div class="d-flex flex-wrap gap-2 mb-3">
                                                        <button type="button" class="btn btn-outline-secondary btn-sm" id="addAttribute">+ Add Attribute</button>
                                                        <div class="dropdown">
                                                            <button type="button" class="btn btn-outline-primary btn-sm dropdown-toggle" data-bs-toggle="dropdown" id="libraryBtn">
                                                                <i class="bi bi-collection me-1"></i>From library
                                                            </button>
                                                            <ul class="dropdown-menu" id="libraryMenu" style="max-height:320px;overflow:auto">
                                                                <li><span class="dropdown-item-text text-muted small">Loading…</span></li>
                                                            </ul>
                                                        </div>
                                                        <button type="button" class="btn btn-primary btn-sm" id="generateVariations">Generate Variations</button>
                                                        <a href="{{ route('web.catalog.attributes.index') }}" target="_blank" class="btn btn-link btn-sm">Manage library</a>
                                                    </div>
                                                    <hr>
                                                    <div id="bulkFillBar" class="row g-2 align-items-end mb-2 d-none">
                                                        <div class="col-auto small fw-semibold pt-1">Fill all rows:</div>
                                                        <div class="col"><input type="number" step="0.01" min="0" id="bulk_cost" class="form-control form-control-sm" placeholder="Cost"></div>
                                                        <div class="col"><input type="number" step="0.01" min="0" id="bulk_price" class="form-control form-control-sm" placeholder="Price"></div>
                                                        <div class="col"><input type="number" step="0.01" min="0" id="bulk_sale" class="form-control form-control-sm" placeholder="Sale price"></div>
                                                        <div class="col"><input type="number" step="1" min="0" id="bulk_stock" class="form-control form-control-sm" placeholder="Add stock"></div>
                                                        <div class="col-auto"><button type="button" class="btn btn-sm btn-secondary" id="applyBulkFill">Apply</button></div>
                                                    </div>
                                                    <div id="variationsTable"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    {{-- Right column --}}
                                    <div class="col-lg-4">
                                        <div class="card mb-3">
                                            <div class="card-body">
                                                <label class="form-label">Thumbnail</label>
                                                <input type="file" name="thumbnail" id="thumbnail_input" class="form-control mb-2" accept="image/*">
                                                <div class="text-center">
                                                    <img id="thumbnail_preview" src="" class="img-fluid rounded" style="max-height:200px;display:none;">
                                                    <div id="thumbnail_placeholder" class="text-muted"><i class="bi bi-image display-4"></i><p>No image</p></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card mb-3">
                                            <div class="card-body">
                                                <label class="form-label">Gallery</label>
                                                <input type="file" name="images[]" id="gallery_input" multiple class="form-control mb-3" accept="image/*">
                                                <div id="imageGallery" class="row g-2"></div>
                                            </div>
                                        </div>
                                        <div class="card mb-3">
                                            <div class="card-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Brand</label>
                                                    <select name="brand_id" id="brand_id" class="form-control">
                                                        <option value="">No Brand</option>
                                                        @foreach($brands as $brand)
                                                            <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Category</label>
                                                    <select name="category_id" id="category_id" class="form-control">
                                                        <option value="">Select Category</option>
                                                        @foreach($categories as $cat)
                                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Primary Unit *</label>
                                                    <select name="primary_unit_id" id="primary_unit_id" class="form-control" required>
                                                        <option value="">Select Unit</option>
                                                        @foreach($units as $unit)
                                                            <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->short_name }})</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="card mb-3">
                                            <div class="card-body">
                                                <h6 class="mb-3">Additional Units</h6>
                                                <div id="unitsContainer"></div>
                                                <button type="button" class="btn btn-outline-secondary btn-sm mt-2" id="addUnit">+ Add Unit</button>
                                            </div>
                                        </div>

                                        <div class="card mb-3 border-primary border-opacity-25">
                                            <div class="card-header bg-primary bg-opacity-10">
                                                <h6 class="card-title mb-0 text-primary">
                                                    <i class="bi bi-phone me-1"></i> App Display Flags
                                                </h6>
                                                <small class="text-muted">Controls which filter chips this product appears under in the mobile app</small>
                                            </div>
                                            <div class="card-body">
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" name="is_featured" id="is_featured">
                                                    <label class="form-check-label fw-semibold" for="is_featured">
                                                        <i class="bi bi-star-fill text-warning me-1"></i> Featured
                                                    </label>
                                                    <div class="text-muted small">Shows on the Store featured section</div>
                                                </div>
                                                <hr class="my-2">
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" name="is_new" id="is_new">
                                                    <label class="form-check-label fw-semibold text-success" for="is_new">✨ New</label>
                                                    <div class="text-muted small">Shows under the "New" filter chip</div>
                                                </div>
                                                <div class="form-check form-switch mb-3">
                                                    <input class="form-check-input" type="checkbox" name="is_trending" id="is_trending">
                                                    <label class="form-check-label fw-semibold text-danger" for="is_trending">🔥 Trending</label>
                                                    <div class="text-muted small">Shows under the "Trending" filter chip</div>
                                                </div>
                                                <div class="form-check form-switch mb-0">
                                                    <input class="form-check-input" type="checkbox" name="is_top_rated" id="is_top_rated">
                                                    <label class="form-check-label fw-semibold text-warning" for="is_top_rated">⭐ Top Rated</label>
                                                    <div class="text-muted small">Shows under the "Top Rated" filter chip</div>
                                                </div>
                                                <div class="alert alert-info py-2 mt-3 mb-0" style="font-size:12px;">
                                                    <i class="bi bi-tag me-1"></i> <strong>On Sale</strong> is automatic — set a Sale Price to enable it.
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    <span class="spinner-border spinner-border-sm d-none me-1" id="submitSpinner"></span>
                                    Save Product
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]');
    if (csrfToken) {
        axios.defaults.headers.common['X-CSRF-TOKEN'] = csrfToken.getAttribute('content');
    }

    // ==================== DISCOUNT FUNCTION ====================
    function calculateSalePrice(price, discount) {
        if (!price || price <= 0 || !discount || discount <= 0) return '';
        return (price * (1 - discount / 100)).toFixed(2);
    }

    // Calculate discount percentage from price and sale price
    function calculateDiscountPercentage(price, salePrice) {
        if (!price || price <= 0 || !salePrice || salePrice <= 0 || salePrice >= price) return 0;
        return Math.round(((price - salePrice) / price) * 100);
    }

    function updateMainSalePrice() {
        const price = parseFloat(document.getElementById('price')?.value) || 0;
        const discount = parseFloat(document.getElementById('discount_percent')?.value) || 0;
        const salePriceInput = document.getElementById('sale_price');
        if (salePriceInput) {
            salePriceInput.value = calculateSalePrice(price, discount);
        }
    }

    function updateVariationSalePrices() {
        const discount = parseFloat(document.getElementById('discount_percent')?.value) || 0;
        const variationRows = document.querySelectorAll('#variationsTable tbody tr');

        variationRows.forEach(row => {
            const priceInput = row.querySelector('input[name*="[price]"]');
            const saleInput = row.querySelector('input[name*="[sale_price]"]');
            const badge = row.querySelector('.variation-discount-badge');
            if (priceInput && saleInput) {
                const price = parseFloat(priceInput.value) || 0;
                const salePrice = calculateSalePrice(price, discount);
                saleInput.value = salePrice;
                if (badge) {
                    badge.textContent = discount > 0 ? discount + '%' : '';
                }
            }
        });
    }

    // Update discount percentage when price or sale price changes
    function updateDiscountFromPrices() {
        const price = parseFloat(document.getElementById('price')?.value) || 0;
        const salePrice = parseFloat(document.getElementById('sale_price')?.value) || 0;
        const discountInput = document.getElementById('discount_percent');
        if (discountInput) {
            discountInput.value = calculateDiscountPercentage(price, salePrice);
        }
    }

    // Update variation discount badge when individual variation price/sale changes
    function updateVariationDiscountBadge(row) {
        const priceInput = row.querySelector('input[name*="[price]"]');
        const saleInput = row.querySelector('input[name*="[sale_price]"]');
        const badge = row.querySelector('.variation-discount-badge');

        if (priceInput && saleInput && badge) {
            const price = parseFloat(priceInput.value) || 0;
            const salePrice = parseFloat(saleInput.value) || 0;
            const discount = calculateDiscountPercentage(price, salePrice);
            badge.textContent = discount > 0 ? discount + '%' : '';
        }
    }

    function updateAllPrices() {
        updateMainSalePrice();
        updateVariationSalePrices();
    }

    // Price and discount listeners with keyup support
    document.getElementById('price')?.addEventListener('input', updateAllPrices);
    document.getElementById('price')?.addEventListener('keyup', updateAllPrices);
    document.getElementById('discount_percent')?.addEventListener('input', updateAllPrices);
    document.getElementById('discount_percent')?.addEventListener('keyup', updateAllPrices);

    // When sale price is manually changed, calculate discount percentage
    document.getElementById('sale_price')?.addEventListener('input', updateDiscountFromPrices);
    document.getElementById('sale_price')?.addEventListener('keyup', updateDiscountFromPrices);

    // ==================== TOGGLE FLAGS ====================
    // Delegated so it keeps working on every DataTable page
    function initializeFlagToggles() {
        document.addEventListener('change', function (e) {
            if (e.target.classList.contains('flag-toggle')) { handleFlagChange(e); }
        });
    }

    async function handleFlagChange(event) {
        const toggle = event.target;
        const productId = toggle.dataset.id;
        const flag = toggle.dataset.flag;
        const value = toggle.checked;
        const originalState = !value;
        toggle.disabled = true;

        try {
            await axios.patch(`/web/products/${productId}/flags`, { flag, value });
            Swal.fire({ icon: 'success', title: 'Updated!', timer: 1500, showConfirmButton: false, toast: true, position: 'bottom-end' });
        } catch (error) {
            toggle.checked = originalState;
            Swal.fire({ icon: 'error', title: 'Error', text: error.response?.data?.message || 'Failed to update flag' });
        } finally {
            toggle.disabled = false;
        }
    }

    initializeFlagToggles();

    // ==================== BULK ACTIONS ====================
    let selectedProducts = [];

    function updateSelectedCount() {
        selectedProducts = Array.from(document.querySelectorAll('.row-select:checked')).map(cb => cb.value);
        const dropdown = document.getElementById('bulkActionsDropdown');
        const countEl = document.getElementById('selectedCount');
        if (countEl) countEl.textContent = selectedProducts.length;
        if (dropdown) dropdown.style.display = selectedProducts.length > 0 ? 'block' : 'none';
    }

    document.getElementById('selectAll')?.addEventListener('change', function() {
        document.querySelectorAll('.row-select').forEach(cb => cb.checked = this.checked);
        updateSelectedCount();
    });

    document.addEventListener('change', function(e) {
        if (e.target.classList.contains('row-select')) {
            updateSelectedCount();
            const allChecked = document.querySelectorAll('.row-select:checked').length === document.querySelectorAll('.row-select').length;
            if (document.getElementById('selectAll')) {
                document.getElementById('selectAll').checked = allChecked;
            }
        }
    });

    document.querySelectorAll('.flag-bulk-action').forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            const flag = this.dataset.flag;
            const value = this.dataset.value === '1';

            if (selectedProducts.length === 0) {
                Swal.fire('No Selection', 'Please select at least one product.', 'warning');
                return;
            }

            Swal.fire({
                title: 'Update Flags?',
                text: `This will update ${selectedProducts.length} product(s).`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Yes, Update'
            }).then(result => {
                if (result.isConfirmed) {
                    axios.post('/web/products/bulk-flags', {
                        product_ids: selectedProducts,
                        flag: flag,
                        value: value
                    }).then(res => {
                        Swal.fire('Success', res.data.message, 'success'); window.productsTable && window.productsTable.ajax.reload(null, false);
                    }).catch(err => {
                        Swal.fire('Error', err.response?.data?.message || 'Failed to update', 'error');
                    });
                }
            });
        });
    });

    // ==================== UTILITY FUNCTIONS ====================
    window.copyBarcode = function(barcode) {
        navigator.clipboard.writeText(barcode).then(() => {
            Swal.fire({ icon: 'success', title: 'Copied!', timer: 1500, showConfirmButton: false });
        });
    };

    // ==================== SERVER-SIDE TABLE ====================
    window.productsTable = GZ.dt('#productsTable', {
        url: @json(route('web.products.data')),
        order: [[1, 'asc']],
        filters: function () {
            return {
                category_id: $('#categoryFilter').val(), brand_id: $('#brandFilter').val(),
                stock: $('#stockFilter').val(), app_filter: $('#appFilterFilter').val(),
                image_filter: $('#imageFilter').val()
            };
        },
        columns: [
            { data: 'checkbox',    name: 'checkbox',    orderable: false, searchable: false },
            { data: 'product',     name: 'product' },
            { data: 'barcode',     name: 'products.barcode' },
            { data: 'category',    name: 'category' },
            { data: 'cost_price',  name: 'products.cost_price', searchable: false },
            { data: 'price',       name: 'products.price',      searchable: false },
            { data: 'margin',      name: 'margin',      orderable: false, searchable: false },
            { data: 'stock',       name: 'products.stock',      searchable: false },
            { data: 'sold',        name: 'sold',                searchable: false },
            { data: 'flags',       name: 'flags',       orderable: false, searchable: false },
            { data: 'is_featured', name: 'products.is_featured', searchable: false },
            { data: 'action',      name: 'action',      orderable: false, searchable: false }
        ],
        onDraw: function () {
            var all = document.getElementById('selectAll'); if (all) all.checked = false;
            updateSelectedCount();
        }
    });
    var initialSearch = @json(request('search', ''));
    if (initialSearch) { window.productsTable.search(initialSearch).draw(); }

    document.getElementById('clearFilters')?.addEventListener('click', function () {
        ['categoryFilter', 'brandFilter', 'stockFilter', 'appFilterFilter', 'imageFilter'].forEach(function (id) { document.getElementById(id).value = ''; });
        window.productsTable.search('').ajax.reload();
    });

    // Bulk actions › Change prices…: open the bulk price page with the ticked products
    document.getElementById('bulkChangePrices')?.addEventListener('click', function (e) {
        e.preventDefault();
        const ids = Array.from(document.querySelectorAll('.row-select:checked')).map(cb => cb.value);
        if (!ids.length) return;
        window.location.href = @json(route('web.price-adjustments.index')) + '?ids=' + ids.join(',');
    });

    // Bulk actions › Add stock…: open the bulk stock page with the ticked products
    document.getElementById('bulkAddStock')?.addEventListener('click', function (e) {
        e.preventDefault();
        const ids = Array.from(document.querySelectorAll('.row-select:checked')).map(cb => cb.value);
        if (!ids.length) return;
        window.location.href = @json(route('web.stock-adjustments.index')) + '?ids=' + ids.join(',');
    });

    // Photo stats: clicking a number shows those products in the table below
    document.querySelectorAll('[data-image-filter]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('imageFilter').value = btn.dataset.imageFilter;
            if (btn.dataset.category) document.getElementById('categoryFilter').value = btn.dataset.category;
            window.productsTable.ajax.reload();
            document.getElementById('productsTable').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    // ==================== RESET FORM ====================
    window.resetForm = function() {
        document.getElementById('productForm').reset();
        document.getElementById('product_id').value = '';
        document.getElementById('modalTitle').textContent = 'Add Product';
        document.getElementById('mediaPageLink')?.classList.add('d-none');
        document.getElementById('bulkFillBar')?.classList.add('d-none');
        document.getElementById('thumbnail_preview').style.display = 'none';
        document.getElementById('thumbnail_preview').src = '';
        document.getElementById('thumbnail_placeholder').style.display = 'block';
        document.getElementById('imageGallery').innerHTML = '';
        document.getElementById('variationsTable').innerHTML = '';
        document.getElementById('unitsContainer').innerHTML = '';
        document.getElementById('primary_unit_id').value = '';
        document.getElementById('discount_percent').value = '';
        document.getElementById('sale_price').value = '';

        const attributesContainer = document.getElementById('attributesContainer');
        if (attributesContainer) {
            attributesContainer.innerHTML = `
                <div class="row g-3 align-items-end attribute-row">
                    <div class="col-md-4"><input type="text" class="form-control" placeholder="e.g. Color" name="attributes[0][name]"></div>
                    <div class="col-md-6"><input type="text" class="form-control" placeholder="Red, Blue, Green" name="attributes[0][values]"></div>
                    <div class="col-md-2"><button type="button" class="btn btn-danger btn-sm remove-attribute">Remove</button></div>
                </div>
            `;
        }
        unitIndex = 1;
        attrIndex = 1;
    };

    // ==================== EDIT PRODUCT ====================
    document.addEventListener('click', function(e) {
        if (e.target.matches('.edit-item-btn') || e.target.closest('.edit-item-btn')) {
            const btn = e.target.matches('.edit-item-btn') ? e.target : e.target.closest('.edit-item-btn');
            const id = btn.dataset.id;
            if (!id) return;

            Swal.fire({ title: 'Loading...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

            axios.get(`/web/products/${id}/edit`)
                .then(response => {
                    const p = response.data;
                    resetForm();

                    // Basic Info
                    document.getElementById('product_id').value = p.id;
                    document.getElementById('title').value = p.title || '';
                    document.getElementById('sku').value = p.sku || '';
                    document.getElementById('barcode').value = p.barcode || '';
                    document.getElementById('price').value = p.price || '';
                    document.getElementById('cost_price').value = p.cost_price || 0;
                    document.getElementById('sale_price').value = p.sale_price || '';
                    document.getElementById('description').value = p.description || '';
                    document.getElementById('product_type').value = p.product_type || 'simple';
                    document.getElementById('brand_id').value = p.brand_id || '';
                    document.getElementById('category_id').value = p.category_id || '';
                    document.getElementById('primary_unit_id').value = p.primary_unit_id || '';

                    // Calculate and set discount percentage
                    const price = parseFloat(p.price) || 0;
                    const salePrice = parseFloat(p.sale_price) || 0;
                    const discountPercent = calculateDiscountPercentage(price, salePrice);
                    document.getElementById('discount_percent').value = discountPercent;

                    // Flags
                    document.getElementById('is_featured').checked = !!p.is_featured;
                    document.getElementById('is_new').checked = !!p.is_new;
                    document.getElementById('is_trending').checked = !!p.is_trending;
                    document.getElementById('is_top_rated').checked = !!p.is_top_rated;

                    // Thumbnail
                    if (p.thumbnail) {
                        document.getElementById('thumbnail_preview').src = p.thumbnail;
                        document.getElementById('thumbnail_preview').style.display = 'block';
                        document.getElementById('thumbnail_placeholder').style.display = 'none';
                    }

                    // Additional Units
                    const unitsContainer = document.getElementById('unitsContainer');
                    if (unitsContainer && p.additional_units && p.additional_units.length > 0) {
                        unitsContainer.innerHTML = '';
                        p.additional_units.forEach((unit, index) => {
                            unitsContainer.insertAdjacentHTML('beforeend', `
                                <div class="row g-3 align-items-end unit-row mt-3">
                                    <div class="col-md-5">
                                        <select name="units[${index}][unit_id]" class="form-control">
                                            <option value="">Select Unit</option>
                                            @foreach($units as $unit)
                                                <option value="{{ $unit->id }}" ${unit.unit_id == {{ $unit->id }} ? 'selected' : ''}>
                                                    {{ $unit->name }} ({{ $unit->short_name }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-5">
                                        <input type="number" step="0.01" name="units[${index}][quantity_per_unit]"
                                               class="form-control" placeholder="Qty per primary unit"
                                               value="${unit.quantity_per_unit}">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-danger btn-sm remove-unit">Remove</button>
                                    </div>
                                </div>
                            `);
                        });
                    }

                    // Gallery
                    const gallery = document.getElementById('imageGallery');
                    if (gallery && p.gallery && p.gallery.length > 0) {
                        gallery.innerHTML = '';
                        p.gallery.forEach(img => {
                            gallery.insertAdjacentHTML('beforeend', `
                                <div class="col-4 gallery-item">
                                    <div class="position-relative">
                                        <img src="${img.url}" class="img-fluid rounded" style="max-height:80px;width:100%;object-fit:cover;">
                                        <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 remove-gallery-img" data-image-id="${img.id}">×</button>
                                    </div>
                                </div>
                            `);
                        });
                    }

                    // Attributes
                    const attributesContainer = document.getElementById('attributesContainer');
                    if (attributesContainer && p.attributes && p.attributes.length > 0) {
                        attributesContainer.innerHTML = '';
                        p.attributes.forEach((attr, index) => {
                            attributesContainer.insertAdjacentHTML('beforeend', `
                                <div class="row g-3 align-items-end attribute-row mt-3">
                                    <div class="col-md-4">
                                        <input type="text" class="form-control" placeholder="e.g. Color"
                                               name="attributes[${index}][name]" value="${attr.name}">
                                    </div>
                                    <div class="col-md-6">
                                        <input type="text" class="form-control" placeholder="Red, Blue, Green"
                                               name="attributes[${index}][values]" value="${attr.values}">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-danger btn-sm remove-attribute">Remove</button>
                                    </div>
                                </div>
                            `);
                        });
                    }

                    // Variations with existing images - FIXED to show SKU, Barcode, Cost Price
                    if (p.variations && p.variations.length > 0) {
                        const variationsTable = document.getElementById('variationsTable');
                        if (variationsTable) {
                            let html = `<div class="table-responsive"><table class="table table-bordered table-hover"><thead class="table-light"><tr>
                                <th>Variant</th>
                                <th>SKU</th>
                                <th>Barcode</th>
                                <th>Cost Price</th>
                                <th>Price</th>
                                <th>Sale Price</th>
                                <th class="text-center">Stock</th>
                                <th>Add stock</th>
                                <th>Image</th>
                                <th>Action</th>
                            </tr></thead><tbody>`;

                            p.variations.forEach((varItem, index) => {
                                const badges = Object.entries(varItem.attributes || {})
                                    .map(([k, v]) => `<span class="badge bg-primary me-1">${k}: ${v}</span>`).join(' ');

                                const hiddens = Object.entries(varItem.attributes || {})
                                    .map(([k, v]) => `<input type="hidden" name="variations[${index}][attributes][${k}]" value="${v}">`).join('');

                                const idHidden = varItem.id ? `<input type="hidden" name="variations[${index}][id]" value="${varItem.id}">` : '';
                                const existingImageHidden = varItem.image_path ? `<input type="hidden" name="variations[${index}][existing_image]" value="${varItem.image_path}">` : '';

                                const imageHtml = varItem.image ?
                                    `<img src="${varItem.image}" class="img-fluid rounded mb-2" style="max-height:60px;width:60px;object-fit:cover;">` : '';

                                // Calculate discount for this variation
                                const varPrice = parseFloat(varItem.price) || 0;
                                const varSalePrice = parseFloat(varItem.sale_price) || 0;
                                const varDiscount = calculateDiscountPercentage(varPrice, varSalePrice);

                                html += `<tr data-key="${variationKey(varItem.attributes || {})}" data-stock="${varItem.stock ?? 0}" data-image="${varItem.image || ''}">
                                    <td><div class="d-flex flex-wrap gap-1">${badges}</div>${hiddens}${idHidden}${existingImageHidden}</td>
                                    <td><input type="text" name="variations[${index}][sku]" class="form-control form-control-sm" value="${varItem.sku || ''}"></td>
                                    <td><input type="text" name="variations[${index}][barcode]" class="form-control form-control-sm" value="${varItem.barcode || ''}"></td>
                                    <td><input type="number" step="0.01" name="variations[${index}][cost_price]" class="form-control form-control-sm" value="${varItem.cost_price || ''}"></td>
                                    <td><input type="number" step="0.01" name="variations[${index}][price]" class="form-control form-control-sm variation-price" required value="${varItem.price || 0}"></td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="number" step="0.01" name="variations[${index}][sale_price]" class="form-control form-control-sm variation-sale-price" value="${varItem.sale_price || ''}">
                                            <span class="input-group-text variation-discount-badge" style="font-size:0.7rem;padding:0 5px;">${varDiscount > 0 ? varDiscount + '%' : ''}</span>
                                        </div>
                                    </td>
                                    <td class="text-center"><span class="badge ${(varItem.stock ?? 0) > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'}">${varItem.stock ?? 0}</span></td>
                                    <td><input type="number" min="0" step="1" name="variations[${index}][add_stock]" class="form-control form-control-sm variation-add-stock" placeholder="0" style="width:80px"></td>
                                    <td>
                                        <div class="d-flex flex-column align-items-center">
                                            ${imageHtml}
                                            <input type="file" name="variations[${index}][image]" class="form-control form-control-sm variation-image" accept="image/*">
                                            <img class="variation-preview mt-2 img-fluid rounded" style="max-height:60px;width:60px;object-fit:cover;display:none;">
                                        </div>
                                    </td>
                                    <td><button type="button" class="btn btn-danger btn-sm remove-variation"><i class="bi bi-trash"></i></button></td>
                                </tr>`;
                            });

                            html += '</tbody></table></div>';
                            variationsTable.innerHTML = html;
                            document.getElementById('bulkFillBar')?.classList.remove('d-none');
                        }
                    }

                    const mediaLink = document.getElementById('mediaPageLink');
                    if (mediaLink && p.media_url) {
                        mediaLink.href = p.media_url;
                        mediaLink.classList.remove('d-none');
                    }

                    toggleVariationsSection();
                    document.getElementById('modalTitle').textContent = 'Edit Product';

                    const modalEl = document.getElementById('showModal');
                    const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                    document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
                    document.body.classList.remove('modal-open');
                    document.body.style.overflow = '';
                    document.body.style.paddingRight = '';
                    modal.show();
                    Swal.close();
                })
                .catch(err => {
                    Swal.fire('Error', 'Failed to load product: ' + (err.response?.data?.message || err.message), 'error');
                });
        }
    });

    // ==================== DELETE PRODUCT ====================
    document.addEventListener('click', function(e) {
        if (e.target.matches('.remove-item-btn') || e.target.closest('.remove-item-btn')) {
            const btn = e.target.matches('.remove-item-btn') ? e.target : e.target.closest('.remove-item-btn');
            const id = btn.dataset.id;
            Swal.fire({
                title: 'Delete Product?',
                text: 'This action cannot be undone!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Yes, delete!'
            }).then(result => {
                if (result.isConfirmed) {
                    axios.delete(`/web/products/${id}`)
                        .then(() => { GZ.toast('Product deleted'); window.productsTable && window.productsTable.ajax.reload(null, false); })
                        .catch(() => Swal.fire('Error', 'Failed to delete', 'error'));
                }
            });
        }
    });

    // ==================== PRODUCT TYPE TOGGLE ====================
    const productTypeSelect = document.getElementById('product_type');
    const variationsSection = document.getElementById('variationsSection');

    function toggleVariationsSection() {
        if (variationsSection) {
            variationsSection.style.display = productTypeSelect?.value === 'variable' ? 'block' : 'none';
        }
    }

    if (productTypeSelect) {
        productTypeSelect.addEventListener('change', toggleVariationsSection);
    }
    toggleVariationsSection();

    // ==================== THUMBNAIL PREVIEW ====================
    document.getElementById('thumbnail_input')?.addEventListener('change', function(e) {
        if (e.target.files[0]) {
            const reader = new FileReader();
            reader.onload = ev => {
                document.getElementById('thumbnail_preview').src = ev.target.result;
                document.getElementById('thumbnail_preview').style.display = 'block';
                document.getElementById('thumbnail_placeholder').style.display = 'none';
            };
            reader.readAsDataURL(e.target.files[0]);
        }
    });

    // ==================== FORM SUBMISSION ====================
    document.getElementById('productForm')?.addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        const id = document.getElementById('product_id')?.value;

        // Handle file uploads - ensure we're sending files correctly
        const variationImageInputs = document.querySelectorAll('.variation-image');
        variationImageInputs.forEach((input, index) => {
            if (input.files && input.files.length > 0) {
                // New file uploaded - will be sent in FormData
                formData.append(`variations[${index}][image]`, input.files[0]);
            }
        });

        if (id) {
            formData.append('_method', 'PUT');
        }

        const btn = document.getElementById('submitBtn');
        const spinner = document.getElementById('submitSpinner');
        if (btn) btn.disabled = true;
        if (spinner) spinner.classList.remove('d-none');

        const url = id ? `/web/products/${id}` : '/web/products';

        axios.post(url, formData, {
            headers: {
                'Content-Type': 'multipart/form-data'
            }
        })
        .then(res => {
            Swal.fire({ icon: 'success', title: 'Success!', text: res.data.message || 'Product saved', showConfirmButton: false, timer: 1500 })
                .then(() => location.reload());
        })
        .catch(err => {
            let msg = 'An error occurred';
            if (err.response?.data?.errors) {
                msg = Object.entries(err.response.data.errors).map(([k, v]) => `${k}: ${v.join(', ')}`).join('<br>');
            } else if (err.response?.data?.message) {
                msg = err.response.data.message;
            }
            Swal.fire({ icon: 'error', title: 'Error', html: msg });
        })
        .finally(() => {
            if (btn) btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');
        });
    });

    // ==================== GENERATE BARCODE ====================
    document.getElementById('generateBarcodeBtn')?.addEventListener('click', () => {
        const sku = document.getElementById('sku')?.value || 'PROD';
        const random = Math.random().toString(36).substring(2, 10).toUpperCase();
        document.getElementById('barcode').value = `${sku}-${random}`.substring(0, 20);
    });

    // ==================== ADD UNIT ====================
    let unitIndex = 1;
    document.getElementById('addUnit')?.addEventListener('click', () => {
        const unitsContainer = document.getElementById('unitsContainer');
        if (unitsContainer) {
            unitsContainer.insertAdjacentHTML('beforeend', `
                <div class="row g-3 align-items-end unit-row mt-3">
                    <div class="col-md-5">
                        <select name="units[${unitIndex}][unit_id]" class="form-control">
                            <option value="">Select Unit</option>
                            @foreach($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->short_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-5">
                        <input type="number" step="0.01" name="units[${unitIndex}][quantity_per_unit]" class="form-control" placeholder="Qty per primary unit">
                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-danger btn-sm remove-unit">Remove</button>
                    </div>
                </div>
            `);
            unitIndex++;
        }
    });

    // ==================== REMOVE HANDLERS ====================
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('remove-unit')) {
            e.target.closest('.unit-row')?.remove();
        }
        if (e.target.classList.contains('remove-attribute')) {
            e.target.closest('.attribute-row')?.remove();
        }
        if (e.target.classList.contains('remove-gallery-img')) {
            const imageId = e.target.dataset.imageId;
            const productId = document.getElementById('product_id')?.value;
            if (productId && imageId) {
                Swal.fire({
                    title: 'Delete Image?',
                    text: 'This action cannot be undone!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Yes, delete!'
                }).then(result => {
                    if (result.isConfirmed) {
                        axios.delete(`/web/products/${productId}/images/${imageId}`)
                            .then(() => {
                                e.target.closest('.gallery-item')?.remove();
                                Swal.fire('Deleted!', 'Image has been deleted', 'success');
                            })
                            .catch(() => Swal.fire('Error', 'Failed to delete image', 'error'));
                    }
                });
            }
        }
    });

    // ==================== ADD ATTRIBUTE ====================
    let attrIndex = 1;
    document.getElementById('addAttribute')?.addEventListener('click', () => {
        const attributesContainer = document.getElementById('attributesContainer');
        if (attributesContainer) {
            attributesContainer.insertAdjacentHTML('beforeend', `
                <div class="row g-3 align-items-end attribute-row mt-3">
                    <div class="col-md-4"><input type="text" class="form-control" placeholder="e.g. Size" name="attributes[${attrIndex}][name]"></div>
                    <div class="col-md-6"><input type="text" class="form-control" placeholder="S, M, L" name="attributes[${attrIndex}][values]"></div>
                    <div class="col-md-2"><button type="button" class="btn btn-danger btn-sm remove-attribute">Remove</button></div>
                </div>
            `);
            attrIndex++;
        }
    });

    // ==================== GENERATE VARIATIONS ====================
    // Rows for combinations that already exist keep their id, prices, image and
    // stock. (Regenerating used to drop the ids, so saving deleted and re-created
    // every variation, which also wiped its stock history.)
    document.getElementById('generateVariations')?.addEventListener('click', function() {
        const attrs = [];
        document.querySelectorAll('.attribute-row').forEach(row => {
            const name = row.querySelector('input[name$="[name]"]')?.value.trim();
            const values = (row.querySelector('input[name$="[values]"]')?.value || '').split(',').map(v => v.trim()).filter(v => v);
            if (name && values.length) attrs.push({ name, values: [...new Set(values)] });
        });

        if (!attrs.length) {
            document.getElementById('variationsTable').innerHTML = '<p class="text-muted">Add at least one attribute</p>';
            return;
        }

        // Snapshot existing rows by combination
        const existing = {};
        document.querySelectorAll('#variationsTable tbody tr[data-key]').forEach(tr => {
            const val = sel => tr.querySelector(sel)?.value ?? '';
            existing[tr.dataset.key] = {
                id: val('input[name$="[id]"]'),
                sku: val('input[name$="[sku]"]'),
                barcode: val('input[name$="[barcode]"]'),
                cost: val('input[name$="[cost_price]"]'),
                price: val('input[name$="[price]"]'),
                sale: val('input[name$="[sale_price]"]'),
                addStock: val('input[name$="[add_stock]"]'),
                existingImage: val('input[name$="[existing_image]"]'),
                image: tr.dataset.image || '',
                stock: tr.dataset.stock,
            };
        });
        const hadExisting = Object.keys(existing).length > 0;

        const combos = attrs.reduce((acc, attr) => acc.flatMap(obj => attr.values.map(val => ({ ...obj, [attr.name]: val }))), [{}]);
        if (combos.length > 200 && !confirm(`This makes ${combos.length} variations. Continue?`)) return;

        const baseSku = document.getElementById('sku')?.value || 'PROD';
        const discount = parseFloat(document.getElementById('discount_percent')?.value) || 0;
        const basePrice = document.getElementById('price')?.value || '';
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

        let html = `<div class="table-responsive"><table class="table table-bordered table-hover"><thead class="table-light"><tr>
            <th>Variant</th>
            <th>SKU</th>
            <th>Barcode</th>
            <th>Cost Price</th>
            <th>Price</th>
            <th>Sale Price</th>
            <th class="text-center">Stock</th>
            <th>Add stock</th>
            <th>Image</th>
            <th>Action</th>
        </tr></thead><tbody>`;

        combos.forEach((combo, i) => {
            const key = variationKey(combo);
            const old = existing[key];
            const badges = Object.entries(combo).map(([k, v]) => `<span class="badge bg-primary me-1">${esc(k)}: ${esc(v)}</span>`).join(' ');
            const hiddens = Object.entries(combo).map(([k, v]) => `<input type="hidden" name="variations[${i}][attributes][${esc(k)}]" value="${esc(v)}">`).join('');
            const random = Math.random().toString(36).substring(2, 8).toUpperCase();
            const bc = old?.barcode || `${baseSku}-${Object.values(combo).join('-')}-${random}`.replace(/\s+/g, '').substring(0, 20);
            const price = old ? old.price : basePrice;
            const sale = old ? old.sale : calculateSalePrice(parseFloat(basePrice) || 0, discount);
            const pct = calculateDiscountPercentage(parseFloat(price) || 0, parseFloat(sale) || 0);
            const stock = old ? (parseInt(old.stock) || 0) : 0;

            html += `<tr data-key="${key}" data-stock="${stock}" data-image="${esc(old?.image || '')}">
                <td><div class="d-flex flex-wrap gap-1">${badges}</div>${hiddens}
                    ${old?.id ? `<input type="hidden" name="variations[${i}][id]" value="${esc(old.id)}">` : ''}</td>
                <td><input type="text" name="variations[${i}][sku]" class="form-control form-control-sm" value="${esc(old?.sku || `${baseSku}-VAR${i+1}`)}"></td>
                <td><input type="text" name="variations[${i}][barcode]" class="form-control form-control-sm" value="${esc(bc)}"></td>
                <td><input type="number" step="0.01" name="variations[${i}][cost_price]" class="form-control form-control-sm" placeholder="0.00" value="${esc(old?.cost || '')}"></td>
                <td><input type="number" step="0.01" name="variations[${i}][price]" class="form-control form-control-sm variation-price" required placeholder="0.00" value="${esc(price)}"></td>
                <td>
                    <div class="input-group input-group-sm">
                        <input type="number" step="0.01" name="variations[${i}][sale_price]" class="form-control form-control-sm variation-sale-price" placeholder="0.00" value="${esc(sale)}">
                        <span class="input-group-text variation-discount-badge" style="font-size:0.7rem;padding:0 5px;">${pct > 0 ? pct + '%' : ''}</span>
                    </div>
                </td>
                <td class="text-center">${old ? `<span class="badge ${stock > 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'}">${stock}</span>` : '<span class="badge bg-info-subtle text-info">New</span>'}</td>
                <td><input type="number" min="0" step="1" name="variations[${i}][add_stock]" class="form-control form-control-sm variation-add-stock" placeholder="0" style="width:80px" value="${esc(old?.addStock || '')}"></td>
                <td>
                    <div class="d-flex flex-column align-items-center">
                        ${old?.image ? `<img src="${esc(old.image)}" class="img-fluid rounded mb-2" style="max-height:60px;width:60px;object-fit:cover;">` : ''}
                        <input type="file" name="variations[${i}][image]" class="form-control form-control-sm variation-image" accept="image/*">
                        <input type="hidden" name="variations[${i}][existing_image]" value="${esc(old?.existingImage || '')}">
                        <img class="variation-preview mt-2 img-fluid rounded" style="max-height:60px;width:60px;object-fit:cover;display:none;">
                    </div>
                </td>
                <td><button type="button" class="btn btn-danger btn-sm remove-variation"><i class="bi bi-trash"></i></button></td>
            </tr>`;
        });

        html += '</tbody></table></div>';
        document.getElementById('variationsTable').innerHTML = html;
        document.getElementById('bulkFillBar')?.classList.remove('d-none');

        // Fresh tables pick up the product-level discount; existing prices are left alone.
        if (!hadExisting && discount > 0) updateVariationSalePrices();
    });

    // Stable key for a combination, e.g. {"Colour":"Red","Size":"M"} (order-independent)
    function variationKey(attrs) {
        const sorted = Object.keys(attrs || {}).sort().reduce((o, k) => { o[k] = String(attrs[k]); return o; }, {});
        return encodeURIComponent(JSON.stringify(sorted));
    }

    // ==================== BULK FILL ====================
    document.getElementById('applyBulkFill')?.addEventListener('click', () => {
        const map = { bulk_cost: '[cost_price]', bulk_price: '[price]', bulk_sale: '[sale_price]', bulk_stock: '[add_stock]' };
        let touched = 0;
        document.querySelectorAll('#variationsTable tbody tr').forEach(row => {
            Object.entries(map).forEach(([id, suffix]) => {
                const v = document.getElementById(id)?.value;
                if (v === '' || v === undefined) return;
                const input = row.querySelector(`input[name$="${suffix}"]`);
                if (input) { input.value = v; touched++; }
            });
            updateVariationDiscountBadge(row);
        });
        if (touched) Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Applied to all rows', timer: 1500, showConfirmButton: false });
    });

    // ==================== ATTRIBUTE LIBRARY ====================
    let attributeLibrary = [];
    axios.get(@json(route('web.catalog.attributes.json'))).then(res => {
        attributeLibrary = res.data.data || [];
        const menu = document.getElementById('libraryMenu');
        if (!menu) return;
        if (!attributeLibrary.length) {
            menu.innerHTML = `<li><a class="dropdown-item small" href="{{ route('web.catalog.attributes.index') }}" target="_blank">Library is empty: set it up</a></li>`;
            return;
        }
        menu.innerHTML = attributeLibrary.map((a, i) => `<li><a class="dropdown-item" href="#" data-lib="${i}">
            ${a.display_type === 'color' ? '<i class="bi bi-palette me-1"></i>' : '<i class="bi bi-tag me-1"></i>'}${a.name}
            <small class="text-muted">(${a.values.length})</small></a></li>`).join('');
    }).catch(() => {
        const menu = document.getElementById('libraryMenu');
        if (menu) menu.innerHTML = '<li><span class="dropdown-item-text small text-danger">Could not load library</span></li>';
    });

    document.getElementById('libraryMenu')?.addEventListener('click', e => {
        const link = e.target.closest('[data-lib]');
        if (!link) return;
        e.preventDefault();
        const lib = attributeLibrary[+link.dataset.lib];
        const values = lib.values.map(v => v.value).join(', ');
        // Re-use an empty row if there is one
        const empty = [...document.querySelectorAll('.attribute-row')].find(r =>
            !r.querySelector('input[name$="[name]"]').value.trim() && !r.querySelector('input[name$="[values]"]').value.trim());
        if (empty) {
            empty.querySelector('input[name$="[name]"]').value = lib.name;
            empty.querySelector('input[name$="[values]"]').value = values;
        } else {
            document.getElementById('addAttribute').click();
            const rows = document.querySelectorAll('.attribute-row');
            const row = rows[rows.length - 1];
            row.querySelector('input[name$="[name]"]').value = lib.name;
            row.querySelector('input[name$="[values]"]').value = values;
        }
        Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: `${lib.name} added: delete any values you don't stock, then Generate`, timer: 3500, showConfirmButton: false });
    });

    // ==================== VARIATION IMAGE PREVIEW ====================
    document.addEventListener('change', e => {
        if (e.target.classList.contains('variation-image') && e.target.files[0]) {
            const reader = new FileReader();
            reader.onload = ev => {
                const preview = e.target.closest('td')?.querySelector('.variation-preview');
                if (preview) {
                    preview.src = ev.target.result;
                    preview.style.display = 'block';
                }
            };
            reader.readAsDataURL(e.target.files[0]);
        }
    });

    // Update variation discount badge when price or sale price changes
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('variation-price') || e.target.classList.contains('variation-sale-price')) {
            const row = e.target.closest('tr');
            if (row) {
                updateVariationDiscountBadge(row);
            }
        }
    });

    // ==================== REMOVE VARIATION ====================
    document.addEventListener('click', e => {
        if (e.target.classList.contains('remove-variation') || e.target.closest('.remove-variation')) {
            const btn = e.target.classList.contains('remove-variation') ? e.target : e.target.closest('.remove-variation');
            btn.closest('tr')?.remove();
        }
    });

    // ==================== BULK DISCOUNT ====================
    document.getElementById('applyBulkDiscount')?.addEventListener('click', function() {
        const bulk = parseFloat(document.getElementById('bulk_discount')?.value) || 0;
        if (bulk < 0 || bulk > 100) {
            Swal.fire('Invalid', 'Discount must be 0–100%', 'warning');
            return;
        }
        document.querySelectorAll('#variationsTable tbody tr').forEach(row => {
            const priceInput = row.querySelector('input[name$="[price]"]');
            const saleInput = row.querySelector('input[name$="[sale_price]"]');
            const badge = row.querySelector('.variation-discount-badge');
            const price = parseFloat(priceInput?.value) || 0;
            if (price > 0 && saleInput) {
                const salePrice = (price * (1 - bulk / 100)).toFixed(2);
                saleInput.value = salePrice;
                if (badge) {
                    badge.textContent = bulk > 0 ? bulk + '%' : '';
                }
            }
        });
        Swal.fire('Applied', `${bulk}% discount applied to all variations`, 'success');
    });

    // ==================== MODAL BACKDROP CLEANUP ====================
    document.getElementById('showModal')?.addEventListener('hidden.bs.modal', function() {
        document.querySelectorAll('.modal-backdrop').forEach(b => b.remove());
        document.body.classList.remove('modal-open');
        document.body.style.overflow = '';
        document.body.style.paddingRight = '';
    });

    // ==================== GALLERY IMAGE PREVIEW ====================
    document.getElementById('gallery_input')?.addEventListener('change', function(e) {
        const gallery = document.getElementById('imageGallery');
        if (gallery && e.target.files) {
            Array.from(e.target.files).forEach(file => {
                const reader = new FileReader();
                reader.onload = ev => {
                    gallery.insertAdjacentHTML('beforeend', `
                        <div class="col-4 gallery-item">
                            <div class="position-relative">
                                <img src="${ev.target.result}" class="img-fluid rounded" style="max-height:80px;width:100%;object-fit:cover;">
                                <button type="button" class="btn btn-danger btn-sm position-absolute top-0 end-0 remove-gallery-img">×</button>
                            </div>
                        </div>
                    `);
                };
                reader.readAsDataURL(file);
            });
        }
    });

    // ==================== INITIAL DISCOUNT APPLICATION ====================
    // Apply discount on page load if values exist
    setTimeout(() => {
        updateAllPrices();
    }, 100);
});
</script>
@endsection
