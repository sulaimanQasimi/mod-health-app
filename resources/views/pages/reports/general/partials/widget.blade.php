{{--
    One report section.

    Expects: $widget (key), $table (see GeneralReportService), $label, $icon, $rowLabel
--}}
@php
    $totalLabel = localize('global.total');
    $unknownLabel = localize('general_report.unknown');
@endphp

<div class="card mb-4 gr-widget" data-widget="{{ $widget }}">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h5 class="mb-0">
            <i class="bx {{ $icon }} me-1"></i>{{ localize($label) }}
            <span class="badge bg-label-primary ms-2">{{ number_format($table['grand_total']) }}</span>
        </h5>

        @if (count($table['rows']))
            <div class="d-flex flex-wrap align-items-center gap-2 gr-no-print">
                <span class="text-muted small">
                    {{ localize('general_report.rows_visible') }}: <span class="gr-counter"></span>
                </span>

                <div class="form-check form-switch mb-0">
                    <input class="form-check-input gr-toggle-totals" type="checkbox" id="gr-totals-{{ $widget }}" checked>
                    <label class="form-check-label small" for="gr-totals-{{ $widget }}">
                        {{ localize('general_report.show_totals') }}
                    </label>
                </div>

                <input type="number" min="0" class="form-control form-control-sm gr-min-total" style="width: 130px"
                    placeholder="{{ localize('general_report.min_total') }}"
                    aria-label="{{ localize('general_report.min_total') }}">

                <button type="button" class="btn btn-sm btn-outline-secondary gr-restore">
                    <i class="bx bx-reset me-1"></i>{{ localize('general_report.restore') }}
                </button>

                <button type="button" class="btn btn-sm btn-outline-success gr-export">
                    <i class="bx bx-download me-1"></i>{{ localize('general_report.export_csv') }}
                </button>
            </div>
        @endif
    </div>

    <div class="card-body">
        @if (!count($table['rows']))
            <div class="text-center text-muted py-4">{{ localize('general_report.no_data') }}</div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-center align-middle mb-0 gr-table"
                    data-row-label="{{ localize($rowLabel) }}" data-total-label="{{ $totalLabel }}">
                    <thead class="table-light">
                        <tr>
                            <th rowspan="2">#</th>
                            <th rowspan="2">{{ localize($rowLabel) }}</th>

                            @foreach ($table['groups'] as $group)
                                <th colspan="{{ count($group['columns']) }}" class="gr-group"
                                    data-group="{{ $group['key'] }}">{{ $group['title'] }}</th>
                            @endforeach

                            <th rowspan="2">{{ $totalLabel }}</th>
                        </tr>
                        <tr>
                            @foreach ($table['groups'] as $group)
                                @foreach ($group['columns'] as $column)
                                    <th data-col="{{ $column['id'] }}" data-group="{{ $group['key'] }}"
                                        data-group-title="{{ $group['title'] }}" data-name="{{ $column['name'] }}"
                                        @class(['gr-first-in-group' => $loop->first])>
                                        {{ $column['name'] }}
                                        <button type="button" class="gr-hide-col gr-no-print"
                                            title="{{ localize('general_report.hide_column') }}"
                                            aria-label="{{ localize('general_report.hide_column') }}">
                                            <i class="bx bx-x"></i>
                                        </button>
                                    </th>
                                @endforeach
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($table['rows'] as $row)
                            <tr data-total="{{ $row['total'] }}" data-name="{{ $row['name'] ?? $unknownLabel }}">
                                <td>
                                    <span class="gr-index">{{ $loop->iteration }}</span>
                                </td>
                                <td class="gr-name-cell">
                                    {{ $row['name'] ?? $unknownLabel }}
                                    <button type="button" class="gr-remove-row gr-no-print"
                                        title="{{ localize('general_report.remove_row') }}"
                                        aria-label="{{ localize('general_report.remove_row') }}">
                                        <i class="bx bx-trash"></i>
                                    </button>
                                </td>

                                @foreach ($table['groups'] as $group)
                                    @foreach ($group['columns'] as $column)
                                        <td data-col="{{ $column['id'] }}" @class(['gr-first-in-group' => $loop->first])>{{ $row['cells'][$column['id']] ?? 0 }}</td>
                                    @endforeach
                                @endforeach

                                <td class="fw-bold">{{ $row['total'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>

                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td></td>
                            <td class="text-start">{{ $totalLabel }}</td>

                            @foreach ($table['groups'] as $group)
                                @foreach ($group['columns'] as $column)
                                    <td data-col="{{ $column['id'] }}" @class(['gr-first-in-group' => $loop->first])>{{ $table['column_totals'][$column['id']] ?? 0 }}</td>
                                @endforeach
                            @endforeach

                            <td class="gr-grand">{{ $table['grand_total'] }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </div>
</div>
