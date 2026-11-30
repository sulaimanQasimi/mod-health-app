@extends('layouts.master')

@section('content')
    <div class="container-xxl flex-grow-1 container-p-y">
        <div class="content-wrapper">
            @if (Session::has('success') || Session::has('error') || Session::has('warning'))
                @include('components.toast')
            @endif

            <div class="row g-3 mb-4">
                <div class="col-6 col-xl">
                    <div class="card bg-label-secondary h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="text-muted small mb-1">{{ localize('global.medicine_types') }}</div>
                                    <h4 class="mb-0 text-secondary" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                        {{ number_format($stockStats['medicine_types'] ?? 0) }}
                                    </h4>
                                </div>
                                <span class="badge bg-secondary rounded p-2"><i class="bx bx-capsule bx-sm"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl">
                    <div class="card bg-label-primary h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="text-muted small mb-1">{{ localize('global.total_stock') }}</div>
                                    <h4 class="mb-0 text-primary" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                        {{ number_format($stockStats['left_in_stock'] ?? 0) }}
                                    </h4>
                                </div>
                                <span class="badge bg-primary rounded p-2"><i class="bx bx-package bx-sm"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl">
                    <div class="card bg-label-warning h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="text-muted small mb-1">{{ localize('global.low_stock') }}</div>
                                    <h4 class="mb-0 text-warning" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                        {{ number_format($stockStats['low_stock'] ?? 0) }}
                                    </h4>
                                </div>
                                <span class="badge bg-warning rounded p-2"><i class="bx bx-error bx-sm"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl">
                    <div class="card bg-label-danger h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="text-muted small mb-1">{{ localize('global.out_of_stock') }}</div>
                                    <h4 class="mb-0 text-danger" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                        {{ number_format($stockStats['out_of_stock'] ?? 0) }}
                                    </h4>
                                </div>
                                <span class="badge bg-danger rounded p-2"><i class="bx bx-x-circle bx-sm"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-xl">
                    <div class="card bg-label-info h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="text-muted small mb-1">{{ localize('global.pending_from_depot') }}</div>
                                    <h4 class="mb-0 text-info" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                        {{ number_format($stockStats['pending_from_depot'] ?? 0) }}
                                    </h4>
                                </div>
                                <span class="badge bg-info rounded p-2"><i class="bx bx-time-five bx-sm"></i></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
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
                </div>

                <div class="card-body border-bottom">
                    <form method="GET" action="{{ route('pharmacy_fulfillments.stock') }}" class="row g-3 align-items-end" id="pharmacyStockFilters">
                        <div class="col-md-3">
                            <label for="search" class="form-label">{{ localize('global.search') }}</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bx bx-search"></i></span>
                                <input type="text" class="form-control" id="search" name="search"
                                    value="{{ request('search') }}"
                                    placeholder="{{ localize('global.medicine') }}"
                                    autocomplete="off">
                            </div>
                        </div>

                        <div class="col-md-3">
                            <label for="medicine_id" class="form-label">{{ localize('global.medicine') }}</label>
                            <select class="form-select select2" id="medicine_id" name="medicine_id"
                                data-placeholder="{{ localize('global.all_medicines') }}">
                                <option value="">{{ localize('global.all_medicines') }}</option>
                                @foreach (($medicines ?? collect()) as $medicine)
                                    <option value="{{ $medicine->id }}" @selected((string) request('medicine_id') === (string) $medicine->id)>
                                        {{ $medicine->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        @if ($pharmacies && $pharmacies->isNotEmpty())
                            <div class="col-md-2">
                                <label for="pharmacy_id" class="form-label">{{ localize('global.pharmacy') }}</label>
                                <select class="form-select" id="pharmacy_id" name="pharmacy_id" required onchange="this.form.submit()">
                                    @foreach ($pharmacies as $pharmacy)
                                        <option value="{{ $pharmacy->id }}" {{ (string) ($selectedPharmacyId ?? request('pharmacy_id')) === (string) $pharmacy->id ? 'selected' : '' }}>
                                            {{ $pharmacy->name }}
                                        </option>
                                    @endforeach
                                </select>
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

                        <div class="col-md-1">
                            <label for="per_page" class="form-label">{{ localize('global.per_page') }}</label>
                            <select class="form-select" id="per_page" name="per_page">
                                @foreach ([10, 15, 25, 50] as $perPage)
                                    <option value="{{ $perPage }}" {{ (int) request('per_page', 15) === $perPage ? 'selected' : '' }}>
                                        {{ $perPage }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-auto d-flex gap-2">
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
                                    <th style="width:70px">{{ localize('global.number') }}</th>
                                    <th>{{ localize('global.medicine') }}</th>
                                    <th>{{ localize('global.pharmacy') }}</th>
                                    <th class="text-center" style="width:140px">{{ localize('global.stock') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($stockItems as $index => $row)
                                    @php $stock = (int) $row->stock; @endphp
                                    <tr>
                                        <td>{{ ($stockItems->firstItem() ?? 1) + $index }}</td>
                                        <td>{{ $row->medicine_name ?? 'N/A' }}</td>
                                        <td>{{ $row->pharmacy_name ?? 'N/A' }}</td>
                                        <td class="text-center">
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
                                        <td colspan="4" class="text-center py-4">{{ localize('global.no_pharmacy_stock_found') }}</td>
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
    </div>
@endsection

@push('custom-js')
<script>
    $(function () {
        var $medicine = $('#medicine_id');
        if (!$medicine.length || !$.fn.select2) {
            return;
        }

        if ($medicine.hasClass('select2-hidden-accessible')) {
            $medicine.select2('destroy');
        }

        if (!$medicine.parent().hasClass('position-relative')) {
            $medicine.wrap('<div class="position-relative"></div>');
        }

        $medicine.select2({
            placeholder: $medicine.data('placeholder') || @json(localize('global.all_medicines')),
            allowClear: true,
            width: '100%',
            dropdownParent: $(document.body),
        });
    });
</script>
<style>
    .select2-container {
        width: 100% !important;
    }
    .select2-container--open .select2-dropdown {
        z-index: 3000;
    }
</style>
@endpush
