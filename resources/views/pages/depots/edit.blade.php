@extends('layouts.master')

@section('content')
@php
    $depotType = old('depot_type', $depot->is_base ? 'main' : 'section');
@endphp
<div class="container-xxl flex-grow-1 container-p-y">
    @if (Session::has('success') || Session::has('error'))
        @include('components.toast')
    @endif

    <x-depot.nav-tabs active="index" :urls="$navUrls ?? []" :permissions="$navPermissions ?? null" />

    <div class="card mb-3">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="mb-1">{{ localize('global.depot.edit') }}</h5>
                <small class="text-muted">
                    {{ $depot->name }} —
                    {{ $depotType === 'main' ? localize('global.depot.main_depot') : localize('global.depot.section_depot') }}
                </small>
            </div>
            <a href="{{ route('depots.index') }}" class="btn btn-outline-secondary">
                <i class="bx bx-arrow-back me-1"></i>{{ localize('global.back') }}
            </a>
        </div>
        <div class="card-body">
            <ul class="nav nav-pills mb-4 gap-2" role="tablist">
                <li class="nav-item" role="presentation">
                    <span @class(['nav-link', 'active' => $depotType === 'main', 'disabled' => $depotType !== 'main'])>
                        <i class="bx bx-building-house me-1"></i>
                        {{ localize('global.depot.main_depot') }}
                    </span>
                </li>
                <li class="nav-item" role="presentation">
                    <span @class(['nav-link', 'active' => $depotType === 'section', 'disabled' => $depotType !== 'section'])>
                        <i class="bx bx-git-branch me-1"></i>
                        {{ localize('global.depot.section_depot') }}
                    </span>
                </li>
            </ul>

            <div class="alert alert-danger d-none" id="depot-form-errors"></div>
            <form action="{{ route('depots.update', $depot) }}" method="POST" autocomplete="off" class="js-depot-form">
                @csrf
                @method('PUT')
                <x-depot.depot-form
                    :depot="$depot"
                    :branches="$branches"
                    :departments="$departments"
                    :depots="$depots"
                    :users="$users"
                    :mode="$depotType"
                />
            </form>
        </div>
    </div>
</div>
@endsection

@include('pages.depots.partials.form-scripts')
