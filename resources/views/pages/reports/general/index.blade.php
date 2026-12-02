@extends('layouts.master')
@section('title', localize('global.general_report_title'))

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
                    <h4 class="mb-1">{{ localize('global.general_report_title') }}</h4>
                    <p class="text-muted mb-0">{{ localize('global.general_report_subtitle') }}</p>
                </div>

                @if ($isSearch && count($results))
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-outline-danger" data-gr-export
                            data-url="{{ route('reports.general.export', 'pdf') }}">
                            <i class="bx bxs-file-pdf me-1"></i>{{ localize('global.general_report_export_pdf') }}
                        </button>
                        <button type="button" class="btn btn-outline-success" data-gr-export
                            data-url="{{ route('reports.general.export', 'excel') }}">
                            <i class="bx bxs-file-export me-1"></i>{{ localize('global.general_report_export_excel') }}
                        </button>
                    </div>
                @endif
            </div>

            @include('pages.reports.general.partials.filters')

            @if (!$isSearch)
                <div class="card gr-no-print">
                    <div class="card-body text-center py-5">
                        <i class="bx bx-bar-chart-alt-2 display-4 text-muted"></i>
                        <h5 class="mt-3">{{ localize('global.general_report_empty_title') }}</h5>
                        <p class="text-muted mb-0">{{ localize('global.general_report_empty_hint') }}</p>
                    </div>
                </div>
            @else
                @if ($showHeader)
                    @include('pages.reports.general.partials.header')
                @endif

                @if ($title !== '')
                    <div class="general-report-title">{{ $title }}</div>
                @endif

                @foreach ($results as $widget => $table)
                    @include('pages.reports.general.partials.widget', [
                        'widget' => $widget,
                        'table' => $table,
                        'label' => $widgetCatalog[$widget]['label'],
                        'icon' => $widgetCatalog[$widget]['icon'],
                        'rowLabel' => $rowLabelKeys[$widget],
                    ])
                @endforeach

                <p class="text-muted small gr-no-print">{{ localize('global.general_report_cached_notice') }}</p>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('assets/js/general-report.js') }}?v={{ filemtime(public_path('assets/js/general-report.js')) }}">
    </script>
@endpush
