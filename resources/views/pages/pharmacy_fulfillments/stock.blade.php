@extends('layouts.master')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="content-wrapper">
            @if (Session::has('success') || Session::has('error') || Session::has('warning'))
                @include('components.toast')
            @endif

            <!-- Statistics Cards -->
            <div class="row g-4 mb-4">
                <div class="col-sm-6 col-xl-3">
                    <div class="card bg-label-secondary">
                        <div class="card-body">
                            <div class="d-flex align-items-start justify-content-between">
                                <div class="content-left">
                                    <span>{{ localize('global.medicine_types') }}</span>
                                    <div class="d-flex align-items-end mt-2">
                                        <h4 class="mb-0 text-secondary" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                            {{ number_format($stockStats['medicine_types'] ?? 0) }}
                                        </h4>
                                    </div>
                                </div>
                                <span class="badge bg-secondary rounded p-2">
                                    <i class="bx bx-capsule bx-lg"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card bg-label-warning">
                        <div class="card-body">
                            <div class="d-flex align-items-start justify-content-between">
                                <div class="content-left">
                                    <span>{{ localize('global.pharmacy_outcome') }}</span>
                                    <div class="d-flex align-items-end mt-2">
                                        <h4 class="mb-0 text-warning" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                            {{ number_format($stockStats['distributed'] ?? 0) }}
                                        </h4>
                                    </div>
                                </div>
                                <span class="badge bg-warning rounded p-2">
                                    <i class="bx bx-up-arrow-circle bx-lg"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card bg-label-primary">
                        <div class="card-body">
                            <div class="d-flex align-items-start justify-content-between">
                                <div class="content-left">
                                    <span>{{ localize('global.total_stock') }}</span>
                                    <div class="d-flex align-items-end mt-2">
                                        <h4 class="mb-0 text-primary" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                            {{ number_format($stockStats['left_in_stock'] ?? 0) }}
                                        </h4>
                                    </div>
                                </div>
                                <span class="badge bg-primary rounded p-2">
                                    <i class="bx bx-package bx-lg"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <div class="card bg-label-info">
                        <div class="card-body">
                            <div class="d-flex align-items-start justify-content-between">
                                <div class="content-left">
                                    <span>{{ localize('global.pending_from_depot') }}</span>
                                    <div class="d-flex align-items-end mt-2">
                                        <h4 class="mb-0 text-info" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                            {{ number_format($stockStats['pending_from_depot'] ?? 0) }}
                                        </h4>
                                    </div>
                                </div>
                                <span class="badge bg-info rounded p-2">
                                    <i class="bx bx-time-five bx-lg"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="mb-0">{{ localize('global.pharmacy_stock') }}</h5>
                            @if ($userPharmacies && $userPharmacies->isNotEmpty())
                                <small class="text-muted">
                                    <i class="bx bx-building me-1"></i>
                                    {{ localize('global.pharmacies') }}:
                                    @foreach ($userPharmacies as $pharmacy)
                                        <strong>{{ $pharmacy->name }}</strong>@if (!$loop->last), @endif
                                    @endforeach
                                </small>
                            @endif
                        </div>
                        <div class="pt-3 pt-md-0 text-end">
                            <a class="btn btn-secondary" href="{{ route('pharmacy_fulfillments.index') }}">
                                <i class="bx bx-list-ul me-sm-1"></i>{{ localize('global.pharmacy_fulfillments') }}
                            </a>
                            <a class="btn btn-outline-secondary" href="{{ route('outcomes.index') }}">
                                <i class="bx bx-exit me-sm-1"></i>{{ localize('global.stock_outcome') }}
                            </a>
                        </div>
                    </div>

                    <div class="card-body border-bottom">
                        <form id="stockFiltersForm" method="GET" action="{{ route('pharmacy_fulfillments.stock') }}" class="row g-3">
                            <div class="col-md-3">
                                <label for="search" class="form-label">{{ localize('global.search') }}</label>
                                <input type="text" class="form-control" id="search" name="search"
                                    value="{{ request('search') }}" placeholder="{{ localize('global.search_by_medicine_pharmacy') }}">
                            </div>

                            <div class="col-md-3">
                                <label for="medicine_id" class="form-label">{{ localize('global.medicine') }}</label>
                                <select class="form-select select2" id="medicine_id" name="medicine_id" data-placeholder="{{ localize('global.all_medicines') }}">
                                    <option value="">{{ localize('global.all_medicines') }}</option>
                                    @foreach ($medicines as $medicine)
                                        <option value="{{ $medicine->id }}" {{ (string) request('medicine_id') === (string) $medicine->id ? 'selected' : '' }}>
                                            {{ $medicine->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            @if ($pharmacies && $pharmacies->isNotEmpty())
                                <div class="col-md-3">
                                    <label for="pharmacy_id" class="form-label">{{ localize('global.pharmacy') }}</label>
                                    <select class="form-select" id="pharmacy_id" name="pharmacy_id" required onchange="this.form.submit()">
                                        @foreach ($pharmacies as $pharmacy)
                                            <option value="{{ $pharmacy->id }}" {{ (string) ($selectedPharmacyId ?? request('pharmacy_id')) === (string) $pharmacy->id ? 'selected' : '' }}>
                                                {{ $pharmacy->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">{{ localize('global.select_pharmacy_first_for_user') }}</small>
                                </div>
                            @endif

                            <div class="col-md-2">
                                <label for="stock_status" class="form-label">{{ localize('global.stock_status') }}</label>
                                <select class="form-select" id="stock_status" name="stock_status">
                                    <option value="">{{ localize('global.all_statuses') }}</option>
                                    <option value="out_of_stock" {{ request('stock_status') == 'out_of_stock' ? 'selected' : '' }}>
                                        {{ localize('global.out_of_stock') }}
                                    </option>
                                    <option value="low_stock" {{ request('stock_status') == 'low_stock' ? 'selected' : '' }}>
                                        {{ localize('global.low_stock') }}
                                    </option>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label for="sort_by" class="form-label">{{ localize('global.sort_by') }}</label>
                                <select class="form-select" id="sort_by" name="sort_by">
                                    <option value="medicine" {{ request('sort_by', 'medicine') == 'medicine' ? 'selected' : '' }}>{{ localize('global.medicine') }}</option>
                                    <option value="pharmacy" {{ request('sort_by') == 'pharmacy' ? 'selected' : '' }}>{{ localize('global.pharmacy') }}</option>
                                    <option value="income" {{ request('sort_by') == 'income' ? 'selected' : '' }}>{{ localize('global.stock_income') }}</option>
                                    <option value="outcome" {{ request('sort_by') == 'outcome' ? 'selected' : '' }}>{{ localize('global.pharmacy_outcome') }}</option>
                                    <option value="stock" {{ request('sort_by') == 'stock' ? 'selected' : '' }}>{{ localize('global.stock') }}</option>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label for="sort_order" class="form-label">{{ localize('global.sort_order') }}</label>
                                <select class="form-select" id="sort_order" name="sort_order">
                                    <option value="asc" {{ request('sort_order', 'asc') == 'asc' ? 'selected' : '' }}>{{ localize('global.ascending') }}</option>
                                    <option value="desc" {{ request('sort_order') == 'desc' ? 'selected' : '' }}>{{ localize('global.descending') }}</option>
                                </select>
                            </div>

                            <div class="col-md-2">
                                <label for="per_page" class="form-label">{{ localize('global.per_page') }}</label>
                                <select class="form-select" id="per_page" name="per_page">
                                    @foreach ([10, 15, 25, 50] as $perPage)
                                        <option value="{{ $perPage }}" {{ (int) request('per_page', 15) === $perPage ? 'selected' : '' }}>
                                            {{ $perPage }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bx bx-search"></i> {{ localize('global.search') }}
                                </button>
                                <a href="{{ route('pharmacy_fulfillments.stock') }}" class="btn btn-secondary">
                                    <i class="bx bx-refresh"></i> {{ localize('global.clear') }}
                                </a>
                            </div>
                        </form>
                    </div>

                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="text-muted">
                                {{ localize('global.showing') }} {{ $stockItems->firstItem() ?? 0 }}
                                {{ localize('global.to') }} {{ $stockItems->lastItem() ?? 0 }}
                                @if(method_exists($stockItems, 'total'))
                                    {{ localize('global.of') }} {{ $stockItems->total() }}
                                @endif
                                {{ localize('global.results') }}
                            </span>
                        </div>

                        <div class="table-responsive text-nowrap">
                            <table class="table table-striped align-middle">
                                <thead>
                                    <tr>
                                        <th>{{ localize('global.number') }}</th>
                                        <th>{{ localize('global.medicine') }}</th>
                                        <th>{{ localize('global.pharmacy') }}</th>
                                        <th>{{ localize('global.stock_income') }}</th>
                                        <th>{{ localize('global.pharmacy_outcome') }}</th>
                                        <th>{{ localize('global.stock') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($stockItems as $index => $row)
                                        @php
                                            $stock = (int) $row->stock;
                                            $income = (int) $row->income;
                                            $outcome = (int) $row->outcome;
                                        @endphp
                                        <tr>
                                            <td>{{ ($stockItems->firstItem() ?? 1) + $index }}</td>
                                            <td>{{ $row->medicine_name ?? 'N/A' }}</td>
                                            <td>{{ $row->pharmacy_name ?? 'N/A' }}</td>
                                            <td>
                                                <span class="badge bg-success">{{ number_format($income) }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning">{{ number_format($outcome) }}</span>
                                            </td>
                                            <td>
                                                @if ($stock <= 0)
                                                    <span class="badge bg-danger">{{ number_format($stock) }}</span>
                                                @elseif ($stock <= 10)
                                                    <span class="badge bg-warning text-dark">{{ number_format($stock) }}</span>
                                                @else
                                                    <span class="badge bg-primary">{{ number_format($stock) }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center py-4">{{ localize('global.no_pharmacy_stock_found') }}</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <div class="text-muted">
                                {{ localize('global.page') }} {{ $stockItems->currentPage() }}
                                @if(method_exists($stockItems, 'lastPage'))
                                    {{ localize('global.of') }} {{ $stockItems->lastPage() }}
                                @endif
                            </div>
                            <div>
                                {{ $stockItems->appends(request()->query())->links('pagination::simple-bootstrap-5') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
