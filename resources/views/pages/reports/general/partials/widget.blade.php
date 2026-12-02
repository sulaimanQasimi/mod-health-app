{{--
    One report section.

    Expects: $widget (key), $table (see GeneralReportService), $label, $icon, $rowLabel,
    $totalLabel, $unknownLabel (shared from GeneralReportController)
--}}

<div class="card mb-4 gr-widget" data-widget="{{ $widget }}">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h5 class="mb-0">
            <i class="bx {{ $icon }} me-1"></i>{{ localize($label) }}
            <span class="badge bg-label-primary ms-2">{{ number_format($table['grand_total']) }}</span>
        </h5>

        @if (count($table['rows']))
            <div class="d-flex flex-wrap align-items-center gap-2 gr-no-print">
                <span class="text-muted small">
                    {{ localize('global.general_report_rows_visible') }}: <span class="gr-counter"></span>
                </span>

                <input type="number" min="0" class="form-control form-control-sm gr-min-total" style="width: 130px"
                    placeholder="{{ localize('global.general_report_min_total') }}"
                    aria-label="{{ localize('global.general_report_min_total') }}">

                <button type="button" class="btn btn-sm btn-outline-secondary gr-restore">
                    <i class="bx bx-reset me-1"></i>{{ localize('global.general_report_restore') }}
                </button>

                <button type="button" class="btn btn-sm btn-outline-danger" data-gr-export
                    data-url="{{ route('reports.general.export', 'pdf') }}">
                    <i class="bx bxs-file-pdf me-1"></i>{{ localize('global.general_report_export_pdf') }}
                </button>

                <button type="button" class="btn btn-sm btn-outline-success" data-gr-export
                    data-url="{{ route('reports.general.export', 'excel') }}">
                    <i class="bx bxs-file-export me-1"></i>{{ localize('global.general_report_export_excel') }}
                </button>
            </div>
        @endif
    </div>

    <div class="card-body">
        @if (!count($table['rows']))
            <div class="text-center text-muted py-4">{{ localize('global.general_report_no_data') }}</div>
        @else
            <div class="table-responsive">
                <table class="table table-bordered table-sm text-center align-middle mb-0 gr-table">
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
                                        @class(['gr-first-in-group' => $loop->first])>
                                        {{ $column['name'] }}
                                        <button type="button" class="gr-hide-col gr-no-print"
                                            title="{{ localize('global.general_report_hide_column') }}"
                                            aria-label="{{ localize('global.general_report_hide_column') }}">
                                            <i class="bx bx-x"></i>
                                        </button>
                                    </th>
                                @endforeach
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($table['rows'] as $row)
                            <tr data-row-id="{{ $row['id'] }}" data-total="{{ $row['total'] }}"
                                data-name="{{ $row['name'] ?? $unknownLabel }}">
                                <td>
                                    <span class="gr-index">{{ $loop->iteration }}</span>
                                </td>
                                <td class="gr-name-cell">
                                    {{ $row['name'] ?? $unknownLabel }}
                                    <button type="button" class="gr-remove-row gr-no-print"
                                        title="{{ localize('global.general_report_remove_row') }}"
                                        aria-label="{{ localize('global.general_report_remove_row') }}">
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
