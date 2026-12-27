@extends('layouts.master')

@section('title', 'Bulk stock update')

@php
    $preIds = collect(explode(',', (string) request('ids')))->map(fn ($v) => (int) $v)->filter()->unique()->values();
@endphp

@section('content')
<div class="main-content">
    <div class="page-content">
        <div class="container-fluid">

            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0">Bulk stock update</h4>
                        <div class="page-title-right">
                            <ol class="breadcrumb m-0">
                                <li class="breadcrumb-item"><a href="{{ route('web.products.index') }}">Products</a></li>
                                <li class="breadcrumb-item active">Bulk stock update</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            @if($locations->isEmpty())
                <div class="alert alert-warning">
                    There is no active stock location yet. <a href="{{ route('stock-locations.index') }}">Add one</a> first, then come back here.
                </div>
            @endif

            <div class="alert alert-info">
                Add stock to many products at once. You'll always see a <strong>preview</strong> first, nothing is saved until you press
                <strong>Apply</strong>, and every update can be <strong>undone</strong> from the history at the bottom of this page.
                For products with options (size, colour …) the quantity goes to <strong>each option</strong>.
            </div>

            <div class="row">
                <div class="col-lg-5">
                    <div class="card">
                        <div class="card-body">
                            <form id="bulkStockForm" novalidate>
                                <h6 class="text-uppercase text-muted fs-12 mb-2">1. Which products?</h6>
                                <div class="mb-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="scope" id="scopeAll" value="all" @checked($preIds->isEmpty())>
                                        <label class="form-check-label" for="scopeAll">All products</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="scope" id="scopeCategory" value="category">
                                        <label class="form-check-label" for="scopeCategory">A category (and its sub-categories)</label>
                                    </div>
                                    <select class="form-select form-select-sm mt-1 mb-2 scope-extra" data-for="category" name="category_id" hidden>
                                        <option value="">Choose a category</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                            @foreach($cat->children ?? [] as $child)
                                                <option value="{{ $child->id }}">&nbsp;&nbsp;↳ {{ $child->name }}</option>
                                            @endforeach
                                        @endforeach
                                    </select>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="scope" id="scopeBrand" value="brand">
                                        <label class="form-check-label" for="scopeBrand">A brand</label>
                                    </div>
                                    <select class="form-select form-select-sm mt-1 mb-2 scope-extra" data-for="brand" name="brand_id" hidden>
                                        <option value="">Choose a brand</option>
                                        @foreach($brands as $b)
                                            <option value="{{ $b->id }}">{{ $b->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="scope" id="scopeSelected" value="selected" @checked($preIds->isNotEmpty()) @disabled($preIds->isEmpty())>
                                        <label class="form-check-label" for="scopeSelected">
                                            Products I ticked in the products table
                                            @if($preIds->isNotEmpty())
                                                <span class="badge bg-primary-subtle text-primary">{{ $preIds->count() }} selected</span>
                                            @else
                                                <small class="d-block text-muted">Tick products on <a href="{{ route('web.products.index') }}">All Products</a>, then choose Bulk Actions › Add stock.</small>
                                            @endif
                                        </label>
                                    </div>
                                </div>

                                <h6 class="text-uppercase text-muted fs-12 mb-2">2. Which stock location?</h6>
                                <select class="form-select mb-3" name="location_id">
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->name }}{{ $loc->is_default ? ' (default)' : '' }}</option>
                                    @endforeach
                                </select>

                                <h6 class="text-uppercase text-muted fs-12 mb-2">3. How many?</h6>
                                <div class="row g-2 mb-1">
                                    <div class="col-7">
                                        <select class="form-select" name="method">
                                            @foreach($methods as $k => $label)
                                                <option value="{{ $k }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-5">
                                        <input type="number" class="form-control" name="quantity" min="0" max="100000" step="1" placeholder="50" aria-label="Quantity" required>
                                    </div>
                                </div>
                                <p class="small text-muted mb-3" id="methodHelp"></p>

                                <label class="form-label small mb-1" for="reason">Reason (optional)</label>
                                <input type="text" class="form-control form-control-sm mb-3" name="reason" id="reason" maxlength="200" placeholder="New delivery">

                                <button type="submit" class="btn btn-primary w-100" id="previewBtn" @disabled($locations->isEmpty())><i class="bi bi-eye me-1"></i>Preview changes</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-7">
                    <div class="card">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h5 class="card-title mb-0">Preview</h5>
                            <button type="button" class="btn btn-success btn-sm" id="applyBtn" disabled><i class="bi bi-check2-circle me-1"></i>Apply</button>
                        </div>
                        <div class="card-body" id="previewBox">
                            <p class="text-muted mb-0">Choose your settings and press <strong>Preview changes</strong>.</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h5 class="card-title mb-0">History</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>When</th><th>What</th><th class="text-end">Products</th><th class="text-end">Options</th><th class="text-end">Units</th><th>By</th><th></th></tr>
                            </thead>
                            <tbody>
                                @forelse($history as $h)
                                    <tr class="{{ $h->undone_at ? 'text-muted' : '' }}">
                                        <td class="text-nowrap">{{ $h->created_at?->timezone('Africa/Lagos')->format('d M Y, g:i A') }}</td>
                                        <td>{{ $h->description }}</td>
                                        <td class="text-end">{{ number_format($h->products_changed) }}</td>
                                        <td class="text-end">{{ number_format($h->variations_changed) }}</td>
                                        <td class="text-end">{{ $h->units > 0 ? '+' : '' }}{{ number_format($h->units) }}</td>
                                        <td>{{ trim(($h->user->first_name ?? '') . ' ' . ($h->user->last_name ?? '')) ?: '—' }}</td>
                                        <td class="text-end text-nowrap">
                                            @if($h->undone_at)
                                                <span class="badge bg-secondary-subtle text-secondary">Undone {{ $h->undone_at->timezone('Africa/Lagos')->format('d M, g:i A') }}</span>
                                            @else
                                                <button type="button" class="btn btn-sm btn-outline-danger undo-btn" data-id="{{ $h->id }}" data-desc="{{ $h->description }}">Undo</button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-3">No bulk stock updates yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
(function () {
    const PREVIEW = @json(route('web.stock-adjustments.preview'));
    const APPLY = @json(route('web.stock-adjustments.apply'));
    const UNDO = @json(route('web.stock-adjustments.undo', ['adjustment' => '__ID__']));
    const PRE_IDS = @json($preIds);
    const form = document.getElementById('bulkStockForm');
    const box = document.getElementById('previewBox');
    const applyBtn = document.getElementById('applyBtn');
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    let lastPayload = null;
    const CSRF = @json(csrf_token());

    // POST JSON; resolves {data}, rejects with err.response.data on failure
    async function post(url, body) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF, 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify(body || {}),
            credentials: 'same-origin',
        });
        const data = await res.json().catch(() => ({ message: 'The server returned an unexpected answer (' + res.status + ').' }));
        if (!res.ok || data.success === false) {
            const err = new Error(data.message || 'Request failed');
            err.response = { data };
            throw err;
        }
        return { data };
    }

    function payload() {
        const fd = new FormData(form);
        const p = {
            scope: fd.get('scope'),
            category_id: fd.get('category_id') || null,
            brand_id: fd.get('brand_id') || null,
            location_id: fd.get('location_id'),
            method: fd.get('method'),
            quantity: fd.get('quantity'),
            reason: fd.get('reason'),
        };
        if (p.scope === 'selected') p.ids = PRE_IDS;
        return p;
    }

    function refreshForm() {
        const scope = form.querySelector('[name=scope]:checked')?.value;
        form.querySelectorAll('.scope-extra').forEach(el => { el.hidden = el.dataset.for !== scope; });
        document.getElementById('methodHelp').textContent = form.elements.method.value === 'set'
            ? 'Every product ends up with exactly this many at this location, whatever it has now. Products that have more go down.'
            : 'This many is added on top of what each product already has.';
        // Settings changed: the old preview no longer applies
        lastPayload = null;
        applyBtn.disabled = true;
    }
    form.addEventListener('change', refreshForm);
    form.addEventListener('input', () => { lastPayload = null; applyBtn.disabled = true; });
    refreshForm();

    function errorText(err) {
        const d = err?.response?.data || {};
        if (d.errors) return Object.values(d.errors).flat()[0];
        return d.message || err.message || 'Something went wrong.';
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        const p = payload();
        if (p.quantity === '') { box.innerHTML = '<div class="alert alert-warning mb-0">Enter a quantity.</div>'; return; }
        box.innerHTML = '<p class="text-muted mb-0">Working it out…</p>';
        applyBtn.disabled = true;
        try {
            const { data } = await post(PREVIEW, p);
            const n = v => Number(v).toLocaleString();
            const lines = data.products_changed ? data.sample.length : 0;
            let html = `<p class="mb-2"><strong>${esc(data.description)}</strong></p>
                <div class="d-flex flex-wrap gap-3 mb-3">
                    <div><span class="fs-4 fw-semibold">${n(data.products_changed)}</span> <span class="text-muted">of ${n(data.products_matched)} products will change</span></div>
                    ${data.variations_changed ? `<div><span class="fs-4 fw-semibold">${n(data.variations_changed)}</span> <span class="text-muted">options</span></div>` : ''}
                    ${data.units_added ? `<div><span class="fs-4 fw-semibold text-success">+${n(data.units_added)}</span> <span class="text-muted">units</span></div>` : ''}
                    ${data.units_removed ? `<div><span class="fs-4 fw-semibold text-danger">−${n(data.units_removed)}</span> <span class="text-muted">units</span></div>` : ''}
                </div>`;
            if (data.units_removed) html += `<div class="alert alert-warning py-2">Some products have more than this now, so their stock will go <strong>down</strong>.</div>`;
            if (!lines) {
                html += '<div class="alert alert-secondary mb-0">No stock would change with these settings.</div>';
            } else {
                html += `<div class="table-responsive" style="max-height:420px"><table class="table table-sm mb-0"><thead class="table-light"><tr><th>Product</th><th class="text-end">Now</th><th class="text-end">New</th></tr></thead><tbody>`;
                data.sample.forEach(r => {
                    html += `<tr><td>${esc(r.title)}${r.sku ? `<small class="d-block text-muted">${esc(r.sku)}</small>` : ''}</td>
                        <td class="text-end text-muted">${n(r.before)}</td><td class="text-end fw-semibold">${n(r.after)}</td></tr>`;
                });
                html += '</tbody></table></div>';
                if (lines === 50) html += '<p class="small text-muted mt-2 mb-0">Showing the first 50 changes. The numbers are for the chosen location.</p>';
                lastPayload = { ...p, token: data.token };
                applyBtn.disabled = false;
            }
            box.innerHTML = html;
        } catch (err) {
            box.innerHTML = `<div class="alert alert-danger mb-0">${esc(errorText(err))}</div>`;
        }
    });

    applyBtn.addEventListener('click', async () => {
        if (!lastPayload) return;
        const ok = await Swal.fire({
            title: 'Apply this stock update?',
            text: 'The new stock shows in the app and on the website straight away. You can undo this from the history.',
            icon: 'warning', showCancelButton: true, confirmButtonText: 'Yes, apply', cancelButtonText: 'Cancel',
        });
        if (!ok.isConfirmed) return;
        applyBtn.disabled = true;
        applyBtn.textContent = 'Applying…';
        try {
            const { data } = await post(APPLY, lastPayload);
            await Swal.fire('Done', data.message, 'success');
            window.location.href = window.location.pathname; // fresh page with the new history row
        } catch (err) {
            Swal.fire('Not applied', errorText(err), 'error');
            applyBtn.disabled = false;
            applyBtn.innerHTML = '<i class="bi bi-check2-circle me-1"></i>Apply';
        }
    });

    document.querySelectorAll('.undo-btn').forEach(btn => btn.addEventListener('click', async () => {
        const ok = await Swal.fire({
            title: 'Undo this change?',
            text: btn.dataset.desc + '. The stock this update added is taken back out (or put back). Sales and other changes made since then are kept.',
            icon: 'question', showCancelButton: true, confirmButtonText: 'Yes, undo',
        });
        if (!ok.isConfirmed) return;
        btn.disabled = true;
        try {
            const { data } = await post(UNDO.replace('__ID__', btn.dataset.id));
            await Swal.fire('Undone', data.message, 'success');
            window.location.reload();
        } catch (err) {
            Swal.fire('Could not undo', errorText(err), 'error');
            btn.disabled = false;
        }
    }));
})();
</script>
@endpush
