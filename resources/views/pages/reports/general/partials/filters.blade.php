@php
    $checkedWidgets = (array) old('widgets', $selectedWidgets);
    $headerFields = ['line1', 'line2', 'line3', 'line4', 'line5', 'line6'];
@endphp

<div class="card mb-4 gr-no-print">
    <div class="card-header">
        <h5 class="mb-0"><i class="bx bx-filter-alt me-1"></i>{{ localize('general_report.filters') }}</h5>
    </div>

    <div class="card-body">
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="general-report-form" method="GET" action="{{ route('reports.general.index') }}" autocomplete="off">
            <input type="hidden" name="search" value="1">

            <div class="row g-3">
                <div class="col-md-3">
                    <label for="gr-branch" class="form-label">{{ localize('general_report.branch') }}</label>
                    <select id="gr-branch" name="branch_id" class="form-select" @disabled($lockedBranch)>
                        @unless ($lockedBranch)
                            <option value="">{{ localize('general_report.all_branches') }}</option>
                        @endunless
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $filters['branch_id']) === (string) $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="gr-department" class="form-label">{{ localize('general_report.department') }}</label>
                    <select id="gr-department" name="department_id" class="form-select">
                        <option value="">{{ localize('general_report.all_departments') }}</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id', $filters['department_id']) === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ localize('general_report.department_hint') }}</div>
                </div>

                <div class="col-md-3">
                    <label for="gr-date-from" class="form-label">{{ localize('general_report.date_from') }}</label>
                    <input type="text" id="gr-date-from" name="date_from" class="form-control datepicker_dari"
                        value="{{ old('date_from', $filters['date_from']) }}" placeholder="1405/01/01">
                </div>

                <div class="col-md-3">
                    <label for="gr-date-to" class="form-label">{{ localize('general_report.date_to') }}</label>
                    <input type="text" id="gr-date-to" name="date_to" class="form-control datepicker_dari"
                        value="{{ old('date_to', $filters['date_to']) }}" placeholder="1405/12/29">
                </div>

                <div class="col-12">
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <label class="form-label mb-0">{{ localize('general_report.widgets') }}</label>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary" data-gr-select="all">
                                {{ localize('general_report.select_all') }}
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-gr-select="none">
                                {{ localize('general_report.clear_all') }}
                            </button>
                        </div>
                    </div>

                    <div class="row g-2">
                        @foreach ($widgetCatalog as $key => $widgetInfo)
                            <div class="col-md-4 col-lg-3">
                                <label class="form-check d-flex align-items-center gap-2 border rounded px-3 py-2 mb-0">
                                    <input class="form-check-input mt-0 ms-0" type="checkbox" name="widgets[]"
                                        value="{{ $key }}" @checked(in_array($key, $checkedWidgets, true))>
                                    <span><i class="bx {{ $widgetInfo['icon'] }} me-1"></i>{{ localize($widgetInfo['label']) }}</span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Header and title (print options) --}}
                <div class="col-12">
                    <a class="d-inline-flex align-items-center gap-1" data-bs-toggle="collapse" href="#gr-print-options"
                        role="button" aria-expanded="false" aria-controls="gr-print-options">
                        <i class="bx bx-slider-alt"></i>{{ localize('general_report.print_options') }}
                    </a>

                    <div class="collapse mt-3" id="gr-print-options">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="gr-title" class="form-label">{{ localize('general_report.report_title') }}</label>
                                <input type="text" id="gr-title" name="title" maxlength="200" class="form-control"
                                    value="{{ old('title', $title) }}"
                                    placeholder="{{ localize('general_report.report_title_placeholder') }}">
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <input type="hidden" name="show_header" value="0">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="gr-show-header" name="show_header"
                                        value="1" @checked((bool) old('show_header', $showHeader))>
                                    <label class="form-check-label" for="gr-show-header">
                                        {{ localize('general_report.show_header') }}
                                    </label>
                                </div>
                            </div>

                            @foreach ($headerFields as $index => $field)
                                <div class="col-md-4">
                                    <label for="gr-header-{{ $field }}" class="form-label">
                                        {{ localize('general_report.header_line_' . ($index + 1)) }}
                                    </label>
                                    <input type="text" id="gr-header-{{ $field }}" name="header[{{ $field }}]"
                                        maxlength="150" class="form-control"
                                        value="{{ old('header.' . $field, $headerLines[$field] ?? '') }}">
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bx bx-search me-1"></i>{{ localize('general_report.generate') }}
                </button>

                @if ($isSearch)
                    <button type="submit" name="refresh" value="1" class="btn btn-outline-primary">
                        <i class="bx bx-refresh me-1"></i>{{ localize('general_report.refresh') }}
                    </button>
                @endif

                <a href="{{ route('reports.general.index') }}" class="btn btn-outline-secondary">
                    <i class="bx bx-reset me-1"></i>{{ localize('general_report.reset') }}
                </a>
            </div>
        </form>
    </div>
</div>
