@extends('layouts.master')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    @if (Session::has('success') || Session::has('error') || Session::has('warning'))
        @include('components.toast')
    @endif

    {{-- Header --}}
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-5">
        <div>
            <h4 class="mb-1">{{ localize('global.depot.depot_transactions') }}</h4>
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
            @if($permissions['create'] ?? false)
                <a href="{{ route('depots.transactions.create', ['depot_id' => $depot->id]) }}" class="btn btn-primary">
                    <i class="bx bx-plus me-1"></i>{{ localize('global.depot.stock_adjustment') }}
                </a>
            @endif
            <a href="{{ route('depots.my_stock', ['depot_id' => $depot->id]) }}" class="btn btn-outline-secondary">
                <i class="bx bx-package me-1"></i>{{ localize('global.depot.full_stock') }}
            </a>
        </div>
    </div>

    {{-- Summary cards --}}
    <div class="row g-4 mb-5">
        <div class="col-6 col-lg-3">
            <div class="card bg-label-primary h-100 shadow-none">
                <div class="card-body py-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small mb-2">{{ localize('global.all') }}</div>
                            <h4 class="mb-0 text-primary" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                {{ number_format($stats['total'] ?? 0) }}
                            </h4>
                        </div>
                        <span class="badge bg-primary rounded p-2"><i class="bx bx-transfer bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card bg-label-success h-100 shadow-none">
                <div class="card-body py-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small mb-2">{{ localize('global.completed') }}</div>
                            <h4 class="mb-0 text-success" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                {{ number_format($stats['completed'] ?? 0) }}
                            </h4>
                        </div>
                        <span class="badge bg-success rounded p-2"><i class="bx bx-check-circle bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card bg-label-info h-100 shadow-none">
                <div class="card-body py-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small mb-2">{{ localize('global.depot.stock_in') }}</div>
                            <h4 class="mb-0 text-info" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                {{ number_format($stats['stock_in'] ?? 0) }}
                            </h4>
                        </div>
                        <span class="badge bg-info rounded p-2"><i class="bx bx-down-arrow-circle bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card bg-label-warning h-100 shadow-none">
                <div class="card-body py-4">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="text-muted small mb-2">{{ localize('global.depot.stock_out') }}</div>
                            <h4 class="mb-0 text-warning" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                {{ number_format($stats['stock_out'] ?? 0) }}
                            </h4>
                        </div>
                        <span class="badge bg-warning rounded p-2"><i class="bx bx-up-arrow-circle bx-sm"></i></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters + table --}}
    <div class="card mb-4">
        <div class="card-header border-bottom pb-4">
            <form method="GET" action="{{ route('depots.transactions.my') }}" id="myTxnFilters" class="row g-4 align-items-end">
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
                            value="{{ $filters['search'] ?? '' }}"
                            class="form-control"
                            placeholder="{{ localize('global.depot.search_transaction') }}"
                            autocomplete="off"
                        >
                    </div>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="type">{{ localize('global.type') }}</label>
                    <select name="type" id="type" class="form-select" onchange="this.form.submit()">
                        <option value="">{{ localize('global.all') }}</option>
                        @foreach($typeOptions as $value => $label)
                            <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="item_type">{{ localize('global.item') }}</label>
                    <select name="item_type" id="item_type" class="form-select" onchange="this.form.submit()">
                        <option value="">{{ localize('global.all') }}</option>
                        <option value="medicine" @selected(($filters['item_type'] ?? '') === 'medicine')>{{ localize('global.medicine') }}</option>
                        <option value="tool" @selected(($filters['item_type'] ?? '') === 'tool')>{{ localize('global.depot.tool') }}</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="per_page">{{ localize('global.per_page') }}</label>
                    <select name="per_page" id="per_page" class="form-select" onchange="this.form.submit()">
                        @foreach([10, 15, 25, 50] as $size)
                            <option value="{{ $size }}" @selected((int) ($filters['per_page'] ?? 25) === $size)>{{ $size }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label" for="date_from">{{ localize('global.from') }}</label>
                    <input type="text" name="date_from" id="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control datepicker_dari" autocomplete="off" placeholder="{{ localize('global.from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="date_to">{{ localize('global.to') }}</label>
                    <input type="text" name="date_to" id="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control datepicker_dari" autocomplete="off" placeholder="{{ localize('global.to') }}">
                </div>

                <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">

                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bx bx-search me-1"></i>{{ localize('global.search') }}
                    </button>
                    <a href="{{ route('depots.transactions.my', ['depot_id' => $selectedDepotId]) }}" class="btn btn-outline-secondary">
                        <i class="bx bx-refresh me-1"></i>{{ localize('global.clear') }}
                    </a>
                </div>
            </form>
        </div>

        <div class="card-body pt-4">
            <div class="d-flex flex-wrap gap-2 mb-4">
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

            <div class="d-flex justify-content-between align-items-center mb-4">
                <span class="text-muted small">
                    {{ localize('global.showing') }}
                    {{ $transactions->firstItem() ?? 0 }}
                    {{ localize('global.to') }}
                    {{ $transactions->lastItem() ?? 0 }}
                    {{ localize('global.of') }}
                    {{ $transactions->total() }}
                    {{ localize('global.results') }}
                </span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 56px;">#</th>
                            <th>{{ localize('global.number') }}</th>
                            <th>{{ localize('global.type') }}</th>
                            <th>{{ localize('global.item') }}</th>
                            <th class="text-end">{{ localize('global.quantity') }}</th>
                            <th>{{ localize('global.source') }}</th>
                            <th>{{ localize('global.destination') }}</th>
                            <th>{{ localize('global.status') }}</th>
                            <th>{{ localize('global.date') }}</th>
                            <th class="text-center" style="width: 100px;">{{ localize('global.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $index => $transaction)
                            @php
                                $itemName = $transaction->medicine?->name
                                    ?? $transaction->tool?->displayName()
                                    ?? '—';
                                $unit = $transaction->unit?->symbol ?? $transaction->unit?->name;
                                $source = $transaction->fromDepot?->name ?? $transaction->depot?->name ?? '—';
                                $destination = $transaction->toDepot?->name ?? $transaction->pharmacy?->name ?? '—';
                            @endphp
                            <tr>
                                <td class="text-muted">{{ ($transactions->firstItem() ?? 1) + $index }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $transaction->transaction_number }}</div>
                                    @if($transaction->createdBy)
                                        <small class="text-muted">{{ $transaction->createdBy->name }}</small>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-label-secondary">
                                        <x-depot.type-label :type="$transaction->type" />
                                    </span>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $itemName }}</div>
                                    @if($transaction->medicine_id)
                                        <small class="text-muted">{{ localize('global.medicine') }}</small>
                                    @elseif($transaction->tool_id)
                                        <small class="text-muted">{{ localize('global.depot.tool') }}</small>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <span class="fw-bold" style="font-size: 1.05rem;">{{ number_format($transaction->quantity) }}</span>
                                    @if($unit)
                                        <small class="text-muted d-block">{{ $unit }}</small>
                                    @endif
                                </td>
                                <td>{{ $source }}</td>
                                <td>{{ $destination }}</td>
                                <td>
                                    <x-depot.status-badge :status="$transaction->status" type="transaction" />
                                </td>
                                <td>
                                    {{ $transaction->transaction_date ? verta($transaction->transaction_date)->format('Y-m-d') : '—' }}
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <a class="btn btn-sm btn-icon btn-outline-primary" href="{{ route('depots.transactions.show', $transaction) }}" title="{{ localize('global.view') }}">
                                            <i class="bx bx-show-alt"></i>
                                        </a>
                                        @if(($permissions['cancel'] ?? false) && $transaction->status !== 'cancelled')
                                            <form action="{{ route('depots.transactions.cancel', $transaction) }}" method="POST" class="d-inline">
                                                @csrf
                                                @method('PATCH')
                                                <button class="btn btn-sm btn-icon btn-outline-danger" type="submit" title="{{ localize('global.cancel') }}" onclick="return confirm('{{ localize('global.confirm_delete') }}')">
                                                    <i class="bx bx-x"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center py-5">
                                    <div class="text-muted">
                                        <i class="bx bx-transfer bx-lg d-block mb-2" style="font-size: 2.5rem;"></i>
                                        <div class="fw-semibold mb-1">{{ localize('global.depot.no_transactions') }}</div>
                                        <div class="small">{{ localize('global.depot.no_transactions_hint') }}</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($transactions->hasPages())
                <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                    <div class="text-muted small">
                        {{ localize('global.page') }} {{ $transactions->currentPage() }}
                        {{ localize('global.of') }} {{ $transactions->lastPage() }}
                    </div>
                    <div>
                        {{ $transactions->links('pagination::bootstrap-5') }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
