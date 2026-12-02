@extends('layouts.master')
@section('title', localize('general_report.title'))

@push('styles')
    <link rel="stylesheet"
        href="{{ asset('assets/css/general-report.css') }}?v={{ filemtime(public_path('assets/css/general-report.css')) }}">
@endpush

@section('content')
    <div class="content-wrapper">
        <div class="container-xxl flex-grow-1 container-p-y general-report-page">

            {{-- Page heading --}}
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 gr-no-print">
                <div>
                    <h4 class="mb-1">{{ localize('general_report.title') }}</h4>
                    <p class="text-muted mb-0">{{ localize('general_report.subtitle') }}</p>
                </div>

                @if ($isSearch && count($results))
                    <button type="button" id="general-report-print" class="btn btn-outline-primary">
                        <i class="bx bx-printer me-1"></i>{{ localize('general_report.print') }}
                    </button>
                @endif
            </div>

            @include('pages.reports.general.partials.filters')

            @if (!$isSearch)
                <div class="card gr-no-print">
                    <div class="card-body text-center py-5">
                        <i class="bx bx-bar-chart-alt-2 display-4 text-muted"></i>
                        <h5 class="mt-3">{{ localize('general_report.empty_title') }}</h5>
                        <p class="text-muted mb-0">{{ localize('general_report.empty_hint') }}</p>
                    </div>
                </div>
            @else
                @if ($showHeader)
                    @include('pages.reports.general.partials.header')
                @endif

                @if ($title !== '')
                    <div class="general-report-title">{{ $title }}</div>
                @endif

                <div class="general-report-meta">
                    @if ($branchName)
                        <span class="me-3">{{ localize('general_report.branch_label') }}: <strong>{{ $branchName }}</strong></span>
                    @endif
                    @if ($filters['date_from'] !== '' || $filters['date_to'] !== '')
                        <span>
                            {{ localize('general_report.period') }}:
                            <strong>{{ $filters['date_from'] ?: '...' }} - {{ $filters['date_to'] ?: '...' }}</strong>
                        </span>
                    @endif
                </div>

                @foreach ($results as $widget => $table)
                    @include('pages.reports.general.partials.widget', [
                        'widget' => $widget,
                        'table' => $table,
                        'label' => $widgetCatalog[$widget]['label'],
                        'icon' => $widgetCatalog[$widget]['icon'],
                        'rowLabel' => $rowLabelKeys[$widget],
                    ])
                @endforeach

                <p class="text-muted small gr-no-print">{{ localize('general_report.cached_notice') }}</p>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/general-report.js') }}?v={{ filemtime(public_path('assets/js/general-report.js')) }}">
    </script>
@endpush
