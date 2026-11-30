@extends('layouts.master')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    @if (Session::has('success') || Session::has('error') || Session::has('warning'))
        @include('components.toast')
    @endif

    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h4 class="mb-1">{{ localize('global.depot.full_stock') }}</h4>
            <p class="text-muted mb-0">
                <i class="bx bx-store me-1"></i>{{ $depot->name }}
                @if($depot->is_base)
                    <span class="badge bg-label-warning ms-1">{{ localize('global.depot.base') }}</span>
                @else
                    <span class="badge bg-label-secondary ms-1">{{ localize('global.depot.child') }}</span>
                @endif
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($permissions['request_create'] ?? false)
                <a href="{{ route('depots.requests.create', ['source_depot_id' => $depot->id]) }}" class="btn btn-success">
                    <i class="bx bx-plus-circle me-1"></i>{{ localize('global.depot.new_request') }}
                </a>
            @endif
            @if($permissions['transaction_create'] ?? false)
                <a href="{{ route('depots.transactions.create', ['depot_id' => $depot->id]) }}" class="btn btn-outline-primary">
                    <i class="bx bx-slider-alt me-1"></i>{{ localize('global.depot.stock_adjustment') }}
                </a>
            @endif
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card bg-label-primary h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small mb-1">{{ localize('global.item') }}</div>
                            <h4 class="mb-0 text-primary" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                {{ number_format($stockStats['total_items'] ?? 0) }}
                            </h4>
                        </div>
                        <span class="badge bg-primary rounded p-2"><i class="bx bx-package bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card bg-label-success h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small mb-1">{{ localize('global.quantity') }}</div>
                            <h4 class="mb-0 text-success" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                {{ number_format($stockStats['total_quantity'] ?? 0) }}
                            </h4>
                        </div>
                        <span class="badge bg-success rounded p-2"><i class="bx bx-bar-chart-alt-2 bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card bg-label-warning h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small mb-1">{{ localize('global.low_stock') }}</div>
                            <h4 class="mb-0 text-warning" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                {{ number_format($stockStats['total_low_stock'] ?? 0) }}
                            </h4>
                        </div>
                        <span class="badge bg-warning rounded p-2"><i class="bx bx-error bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card bg-label-danger h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small mb-1">{{ localize('global.out_of_stock') }}</div>
                            <h4 class="mb-0 text-danger" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                {{ number_format($stockStats['total_out_of_stock'] ?? 0) }}
                            </h4>
                        </div>
                        <span class="badge bg-danger rounded p-2"><i class="bx bx-x-circle bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters + table --}}
    <div class="card">
        <div class="card-header border-bottom">
            <form method="GET" action="{{ route('depots.my_stock') }}" id="myStockFilters" class="row g-3 align-items-end">
                @if($userDepots->count() > 1)
                    <div class="col-md-3">
                        <label class="form-label" for="depot_id">{{ localize('global.depot.depot') }}</label>
                        <select name="depot_id" id="depot_id" class="form-select" onchange="this.form.submit()">
                            @foreach($userDepots as $userDepot)
                                <option value="{{ $userDepot->id }}" @selected((int) $selectedDepotId === (int) $userDepot->id)>
                                    {{ $userDepot->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @else
                    <input type="hidden" name="depot_id" value="{{ $selectedDepotId }}">
                @endif

                <div class="col-md-3">
                    <label class="form-label" for="search">{{ localize('global.search') }}</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bx bx-search"></i></span>
                        <input
                            type="text"
                            id="search"
                            name="search"
                            value="{{ $search }}"
                            class="form-control"
                            placeholder="{{ localize('global.depot.search_item') }}"
                            autocomplete="off"
                        >
                    </div>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="item_type">{{ localize('global.type') }}</label>
                    <select name="item_type" id="item_type" class="form-select" onchange="this.form.submit()">
                        <option value="">{{ localize('global.all') }}</option>
                        <option value="medicine" @selected($itemType === 'medicine')>{{ localize('global.medicine') }}</option>
                        <option value="tool" @selected($itemType === 'tool')>{{ localize('global.depot.tool') }}</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="stock_status">{{ localize('global.stock_status') }}</label>
                    <select name="stock_status" id="stock_status" class="form-select" onchange="this.form.submit()">
                        <option value="" @selected(($filters['stock_status'] ?? '') === '')>{{ localize('global.all') }}</option>
                        <option value="healthy" @selected(($filters['stock_status'] ?? '') === 'healthy')>{{ localize('global.in_stock') }}</option>
                        <option value="low_stock" @selected(($filters['stock_status'] ?? '') === 'low_stock')>{{ localize('global.low_stock') }}</option>
                        <option value="out_of_stock" @selected(($filters['stock_status'] ?? '') === 'out_of_stock')>{{ localize('global.out_of_stock') }}</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="sort_by">{{ localize('global.sort_by') }}</label>
                    <select name="sort_by" id="sort_by" class="form-select" onchange="this.form.submit()">
                        <option value="name" @selected(($filters['sort_by'] ?? 'name') === 'name')>{{ localize('global.name') }}</option>
                        <option value="quantity" @selected(($filters['sort_by'] ?? '') === 'quantity')>{{ localize('global.quantity') }}</option>
                        <option value="item_type" @selected(($filters['sort_by'] ?? '') === 'item_type')>{{ localize('global.type') }}</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="sort_order">{{ localize('global.sort_order') }}</label>
                    <select name="sort_order" id="sort_order" class="form-select" onchange="this.form.submit()">
                        <option value="asc" @selected(($filters['sort_order'] ?? 'asc') === 'asc')>{{ localize('global.ascending') }}</option>
                        <option value="desc" @selected(($filters['sort_order'] ?? '') === 'desc')>{{ localize('global.descending') }}</option>
                    </select>
                </div>

                <input type="hidden" name="per_page" value="{{ $filters['per_page'] ?? 25 }}">

                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-search me-1"></i>{{ localize('global.search') }}
                    </button>
                    <a href="{{ route('depots.my_stock', ['depot_id' => $selectedDepotId]) }}" class="btn btn-outline-secondary">
                        <i class="bx bx-refresh me-1"></i>{{ localize('global.clear') }}
                    </a>
                </div>
            </form>
        </div>

        <div class="card-body">
            <div class="d-flex flex-wrap gap-2 mb-3">
                @foreach($statusChips as $chip)
                    <a
                        href="{{ $chip['url'] }}"
                        @class(['btn btn-sm', 'btn-primary' => $chip['active'], 'btn-outline-secondary' => ! $chip['active']])
                    >
                        <i class="bx {{ $chip['icon'] }} me-1"></i>
                        {{ $chip['label'] }}
                        <span @class(['badge ms-1', 'bg-white text-primary' => $chip['active'], 'bg-label-secondary' => ! $chip['active']])>
                            {{ number_format($chip['count']) }}
                        </span>
                    </a>
                @endforeach
            </div>

            <div class="d-flex justify-content-between align-items-center mb-3">
                <span class="text-muted small">
                    {{ localize('global.showing') }}
                    {{ $stockItems->firstItem() ?? 0 }}
                    {{ localize('global.to') }}
                    {{ $stockItems->lastItem() ?? 0 }}
                    {{ localize('global.of') }}
                    {{ $stockItems->total() }}
                    {{ localize('global.results') }}
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 56px;">#</th>
                            <th>{{ localize('global.item') }}</th>
                            <th style="width: 120px;">{{ localize('global.type') }}</th>
                            <th style="min-width: 180px;">{{ localize('global.stock_status') }}</th>
                            <th class="text-end" style="width: 110px;">{{ localize('global.quantity') }}</th>
                            <th class="text-center" style="width: 90px;">{{ localize('global.unit') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($stockItems as $index => $item)
                            @php
                                $qty = (int) $item['available'];
                                $status = $item['stock_status'];
                                $qtyClass = match ($status) {
                                    'healthy' => 'text-success',
                                    'low_stock' => 'text-warning',
                                    default => 'text-danger',
                                };
                            @endphp
                            <tr>
                                <td class="text-muted">{{ ($stockItems->firstItem() ?? 1) + $index }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $item['name'] }}</div>
                                </td>
                                <td>
                                    <span @class(['badge', 'bg-label-info' => $item['is_tool'], 'bg-label-primary' => ! $item['is_tool']])>
                                        {{ $item['item_type_label'] }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex flex-column gap-1" style="max-width: 200px;">
                                        <span @class(['badge align-self-start', \App\Support\DepotUi::stockLevelBadgeClass($status)])>
                                            {{ \App\Support\DepotUi::stockLevelLabel($status) }}
                                        </span>
                                        <div class="progress" style="height: 6px;">
                                            <div
                                                class="progress-bar {{ \App\Support\DepotUi::stockBarClass($status) }}"
                                                role="progressbar"
                                                style="width: {{ $item['bar_percent'] }}%"
                                            ></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <span class="fw-bold {{ $qtyClass }}" style="font-size: 1.05rem;">
                                        {{ number_format($qty) }}
                                    </span>
                                </td>
                                <td class="text-center text-muted">{{ $item['unit'] ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bx bx-package bx-lg d-block mb-2" style="font-size: 2.5rem;"></i>
                                        <div class="fw-semibold mb-1">{{ localize('global.depot.no_stock_items') }}</div>
                                        <div class="small">{{ localize('global.depot.no_stock_items_hint') }}</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($stockItems->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                    <div class="text-muted small">
                        {{ localize('global.page') }} {{ $stockItems->currentPage() }}
                        {{ localize('global.of') }} {{ $stockItems->lastPage() }}
                    </div>
                    <div>
                        {{ $stockItems->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
