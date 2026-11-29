@extends('layouts.master')

@section('content')
<div class="container-xxl flex-grow-1 container-p-y">
    <div class="content-wrapper">
        @if (Session::has('success') || Session::has('error'))
            @include('components.toast')
        @endif

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-sm-6 col-xl-3">
                <div class="card bg-label-success">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between">
                            <div class="content-left">
                                <span>{{ localize('global.total_pharmacies') }}</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 text-success" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                        {{ number_format($stats['total'] ?? 0) }}
                                    </h4>
                                </div>
                            </div>
                            <span class="badge bg-success rounded p-2">
                                <i class="bx bx-store bx-lg"></i>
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
                                <span>{{ localize('global.active_pharmacies') }}</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 text-primary" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                        {{ number_format($stats['total'] ?? 0) }}
                                    </h4>
                                </div>
                            </div>
                            <span class="badge bg-primary rounded p-2">
                                <i class="bx bx-store-alt bx-lg"></i>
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
                                <span>{{ localize('global.new_this_month') }}</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 text-info" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                        {{ number_format($stats['new_this_month'] ?? 0) }}
                                    </h4>
                                </div>
                            </div>
                            <span class="badge bg-info rounded p-2">
                                <i class="bx bx-plus-circle bx-lg"></i>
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
                                <span>{{ localize('global.total_users') }}</span>
                                <div class="d-flex align-items-end mt-2">
                                    <h4 class="mb-0 text-warning" style="font-size: 1.75rem; font-weight: 700; line-height: 1.2;">
                                        {{ number_format($stats['total_users'] ?? 0) }}
                                    </h4>
                                </div>
                            </div>
                            <span class="badge bg-warning rounded p-2">
                                <i class="bx bx-user bx-lg"></i>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl">
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center border-bottom">
                    <h5 class="mb-0">{{ localize('global.pharmacy_information') }}</h5>
                    <div class="pt-3 pt-md-0 text-end">
                        @can('pharmacy.create')
                            <a class="btn btn-primary" href="{{ route('pharmacies.create') }}">
                                <i class="bx bx-plus me-1"></i>{{ localize('global.create') }}
                            </a>
                        @endcan
                    </div>
                </div>

                <div class="card-body border-bottom">
                    <form method="GET" action="{{ route('pharmacies.index') }}" class="row g-3 align-items-end">
                        <div class="col-md-6">
                            <label class="form-label" for="search">{{ localize('global.search') }}</label>
                            <input
                                type="text"
                                id="search"
                                name="search"
                                value="{{ request('search') }}"
                                class="form-control"
                                placeholder="{{ localize('global.search_by_pharmacy_name') }}"
                            >
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="per_page">{{ localize('global.per_page') }}</label>
                            <select name="per_page" id="per_page" class="form-select" onchange="this.form.submit()">
                                @foreach([10, 15, 25, 50] as $size)
                                    <option value="{{ $size }}" @selected((int) request('per_page', 15) === $size)>{{ $size }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bx bx-search me-1"></i>{{ localize('global.search') }}
                            </button>
                            <a href="{{ route('pharmacies.index') }}" class="btn btn-outline-secondary">
                                <i class="bx bx-refresh me-1"></i>{{ localize('global.clear') }}
                            </a>
                        </div>
                    </form>
                </div>

                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted small">
                            {{ localize('global.showing') }}
                            {{ $pharmacies->firstItem() ?? 0 }}
                            {{ localize('global.to') }}
                            {{ $pharmacies->lastItem() ?? 0 }}
                            {{ localize('global.of') }}
                            {{ $pharmacies->total() }}
                            {{ localize('global.results') }}
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 56px;">{{ localize('global.number') }}</th>
                                    <th>{{ localize('global.pharmacy_name') }}</th>
                                    <th>{{ localize('global.pharmacy_phone') }}</th>
                                    <th>{{ localize('global.pharmacy_address') }}</th>
                                    <th>{{ localize('global.pharmacy_users') }}</th>
                                    <th class="text-center" style="width: 140px;">{{ localize('global.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($pharmacies as $index => $pharmacy)
                                    <tr>
                                        <td class="text-muted">{{ ($pharmacies->firstItem() ?? 1) + $index }}</td>
                                        <td class="fw-semibold">{{ $pharmacy->name }}</td>
                                        <td>{{ $pharmacy->phone ?? '—' }}</td>
                                        <td>
                                            @if($pharmacy->address)
                                                <span title="{{ $pharmacy->address }}">
                                                    {{ \Illuminate\Support\Str::limit($pharmacy->address, 50) }}
                                                </span>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>
                                            @if($pharmacy->activeUsers->isNotEmpty())
                                                @foreach($pharmacy->activeUsers->take(3) as $user)
                                                    <div class="d-flex align-items-center mb-1">
                                                        <div class="avatar avatar-xs me-2">
                                                            <span class="avatar-initial rounded-circle bg-label-primary">
                                                                {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                                            </span>
                                                        </div>
                                                        <div class="flex-grow-1">
                                                            <div class="fw-semibold text-truncate" style="max-width: 140px;">
                                                                {{ $user->name }} {{ $user->last_name ?? '' }}
                                                            </div>
                                                            <small class="text-muted">{{ $user->pivot->role ?? '' }}</small>
                                                        </div>
                                                    </div>
                                                @endforeach
                                                @if($pharmacy->activeUsers->count() > 3)
                                                    <small class="text-muted">+ {{ $pharmacy->activeUsers->count() - 3 }} more</small>
                                                @endif
                                            @else
                                                <span class="text-muted">{{ localize('global.no_users_assigned') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                @can('pharmacy.show')
                                                    <a href="{{ route('pharmacies.show', $pharmacy) }}" class="btn btn-sm btn-icon btn-outline-primary" title="{{ localize('global.show') }}">
                                                        <i class="bx bx-show"></i>
                                                    </a>
                                                @endcan
                                                @can('pharmacy.manage_users')
                                                    <a href="{{ route('pharmacies.manage-users', $pharmacy) }}" class="btn btn-sm btn-icon btn-outline-info" title="{{ localize('global.manage_users') }}">
                                                        <i class="bx bx-user-plus"></i>
                                                    </a>
                                                @endcan
                                                @can('pharmacy.edit')
                                                    <a href="{{ route('pharmacies.edit', $pharmacy) }}" class="btn btn-sm btn-icon btn-outline-secondary" title="{{ localize('global.edit') }}">
                                                        <i class="bx bx-edit"></i>
                                                    </a>
                                                @endcan
                                                @can('pharmacy.delete')
                                                    <form action="{{ route('pharmacies.destroy', $pharmacy) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ localize('global.are_you_sure_delete_pharmacy') }}')">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button type="submit" class="btn btn-sm btn-icon btn-outline-danger" title="{{ localize('global.delete') }}">
                                                            <i class="bx bx-trash"></i>
                                                        </button>
                                                    </form>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center py-5 text-muted">
                                            {{ localize('global.no_pharmacies_found') }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($pharmacies->hasPages())
                        <div class="d-flex justify-content-between align-items-center mt-3 flex-wrap gap-2">
                            <div class="text-muted small">
                                {{ localize('global.page') }} {{ $pharmacies->currentPage() }}
                                {{ localize('global.of') }} {{ $pharmacies->lastPage() }}
                            </div>
                            <div>
                                {{ $pharmacies->links('pagination::bootstrap-5') }}
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
