<?php

return [
    'title' => 'General Report',
    'subtitle' => 'Statistics by department, hospitalization, laboratory and prescriptions',

    // Filters
    'filters' => 'Filters',
    'branch' => 'Branch',
    'all_branches' => 'All branches',
    'department' => 'Department',
    'department_hint' => 'Applied to laboratory tests only',
    'all_departments' => 'All departments',
    'date_from' => 'From date',
    'date_to' => 'To date',
    'widgets' => 'Report sections',
    'select_all' => 'Select all',
    'clear_all' => 'Clear all',

    // Header and title
    'print_options' => 'Header and title',
    'show_header' => 'Show official header',
    'report_title' => 'Report title',
    'report_title_placeholder' => 'Optional title shown above the tables',
    'header_line_1' => 'Header line 1',
    'header_line_2' => 'Header line 2',
    'header_line_3' => 'Header line 3',
    'header_line_4' => 'Header line 4',
    'header_line_5' => 'Header line 5',
    'header_line_6' => 'Header line 6 (department / section)',

    // Actions
    'generate' => 'Generate report',
    'reset' => 'Reset',
    'refresh' => 'Refresh data',
    'print' => 'Print',
    'export_csv' => 'Export CSV',

    // Page states
    'empty_title' => 'No report generated yet',
    'empty_hint' => 'Choose the filters and report sections above, then press "Generate report".',
    'no_data' => 'No data found for the selected filters.',
    'period' => 'Period',
    'branch_label' => 'Branch',
    'cached_notice' => 'Results are cached for a few minutes. Use "Refresh data" to force a recount.',

    // Table tools
    'show_totals' => 'Show totals row',
    'min_total' => 'Minimum total',
    'restore' => 'Restore table',
    'hide_column' => 'Hide column',
    'remove_row' => 'Remove row',
    'rows_visible' => 'Rows',
    'columns_visible' => 'Columns',
    'unknown' => 'Unknown',

    // Validation
    'invalid_date' => 'The date is not a valid Jalali date (example: 1405/01/15).',
    'date_range_invalid' => 'The "from" date must be before or equal to the "to" date.',
    'select_at_least_one_widget' => 'Select at least one report section.',
];
