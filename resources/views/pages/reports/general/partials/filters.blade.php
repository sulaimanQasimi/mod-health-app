<div class="card mb-4 gr-no-print">
    <div class="card-header">
        <h5 class="mb-0"><i class="bx bx-filter-alt me-1"></i>{{ localize('global.general_report_filters') }}</h5>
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
                    <label for="gr-branch" class="form-label">{{ localize('global.general_report_branch') }}</label>
                    <select id="gr-branch" name="branch_id" class="form-select" @disabled($lockedBranch)>
                        @unless ($lockedBranch)
                            <option value="">{{ localize('global.general_report_all_branches') }}</option>
                        @endunless
                        @foreach ($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $filters['branch_id']) === (string) $branch->id)>
                                {{ $branch->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label for="gr-department" class="form-label">{{ localize('global.general_report_department') }}</label>
                    <select id="gr-department" name="department_id" class="form-select select2">
                        <option value="">{{ localize('global.general_report_all_departments') }}</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id', $filters['department_id']) === (string) $department->id)>
                                {{ $department->name }}
                            </option>
                        @endforeach
                    </select>
                    <div class="form-text">{{ localize('global.general_report_department_hint') }}</div>
                </div>

                <div class="col-md-3">
                    <label for="gr-date-from" class="form-label">{{ localize('global.general_report_date_from') }}</label>
                    <input type="text" id="gr-date-from" name="date_from" class="form-control datepicker_dari"
                        value="{{ old('date_from', $filters['date_from']) }}" placeholder="1405/01/01">
                </div>

                <div class="col-md-3">
                    <label for="gr-date-to" class="form-label">{{ localize('global.general_report_date_to') }}</label>
                    <input type="text" id="gr-date-to" name="date_to" class="form-control datepicker_dari"
                        value="{{ old('date_to', $filters['date_to']) }}" placeholder="1405/12/29">
                </div>

                <div class="col-12">
                    <div class="d-flex flex-wrap align-items-center justify-content-between mb-2">
                        <label class="form-label mb-0">{{ localize('global.general_report_widgets') }}</label>
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary" data-gr-select="all">
                                {{ localize('global.general_report_select_all') }}
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-gr-select="none">
                                {{ localize('global.general_report_clear_all') }}
                            </button>
                        </div>
                    </div>

                    <div class="row g-2">
                        @foreach ($widgetCatalog as $key => $widgetInfo)
                            <div class="col-md-4 col-lg-3">
                                <label class="form-check d-flex align-items-start gap-2 border rounded px-3 py-2 mb-0">
                                    <input class="form-check-input mt-1 ms-0" type="checkbox" name="widgets[]"
                                        value="{{ $key }}" @checked(in_array($key, $checkedWidgets, true))>
                                    <span>
                                        <span class="d-block">
                                            <i class="bx {{ $widgetInfo['icon'] }} me-1"></i>{{ localize($widgetInfo['label']) }}
                                        </span>
                                        @if ($key === 'patient-test-registrations')
                                            <span class="d-block text-muted small mt-1">
                                                {{ localize('global.general_report_lab_hint') }}
                                            </span>
                                        @endif
                                    </span>
                                </label>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Header and title (print options) --}}
                <div class="col-12">
                    <button class="btn btn-label-primary" type="button" data-bs-toggle="collapse"
                        data-bs-target="#gr-print-options" aria-expanded="false" aria-controls="gr-print-options">
                        <i class="bx bx-slider-alt me-1"></i>{{ localize('global.general_report_print_options') }}
                    </button>

                    <div class="collapse mt-3" id="gr-print-options">
                        <div class="row g-3">
                            <div class="col-md-8">
                                <label for="gr-title" class="form-label">{{ localize('global.general_report_report_title') }}</label>
                                <input type="text" id="gr-title" name="title" maxlength="200" class="form-control"
                                    value="{{ old('title', $title) }}"
                                    placeholder="{{ localize('global.general_report_report_title_placeholder') }}">
                            </div>

                            <div class="col-md-4 d-flex align-items-end">
                                <input type="hidden" name="show_header" value="0">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="gr-show-header" name="show_header"
                                        value="1" @checked((bool) old('show_header', $showHeader))>
                                    <label class="form-check-label" for="gr-show-header">
                                        {{ localize('global.general_report_show_header') }}
                                    </label>
                                </div>
                            </div>

                            @foreach ($headerFields as $index => $field)
                                <div class="col-md-4">
                                    <label for="gr-header-{{ $field }}" class="form-label">
                                        {{ localize('global.general_report_header_line_' . ($index + 1)) }}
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
                    <i class="bx bx-search me-1"></i>{{ localize('global.general_report_generate') }}
                </button>

                @if ($isSearch)
                    <button type="submit" name="refresh" value="1" class="btn btn-outline-primary">
                        <i class="bx bx-refresh me-1"></i>{{ localize('global.general_report_refresh') }}
                    </button>
                @endif

                <a href="{{ route('reports.general.index') }}" class="btn btn-outline-secondary">
                    <i class="bx bx-reset me-1"></i>{{ localize('global.general_report_reset') }}
                </a>
            </div>
        </form>
    </div>
</div>
