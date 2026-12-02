<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>{{ $title !== '' ? $title : localize('global.general_report_title') }}</title>
    <style>
        body, body * {
            font-family: persian_font, DejaVu Sans, sans-serif;
            font-weight: normal;
        }

        body {
            direction: rtl;
            text-align: right;
            font-size: 10px;
            color: #000;
        }

        .header-table,
        .header-table td {
            border: none;
        }

        .header-table {
            width: 100%;
            border-bottom: 2px solid #000;
            margin-bottom: 10px;
        }

        .header-table td {
            text-align: center;
            vertical-align: middle;
            padding: 2px;
        }

        .header-logo {
            width: 70px;
            height: 70px;
        }

        .header-lines div {
            font-size: 12px;
            line-height: 1.7;
        }

        .header-lines div.first {
            font-size: 14px;
        }

        .report-title {
            text-align: center;
            font-size: 15px;
            margin: 6px 0 10px 0;
        }

        .section-title {
            font-size: 12px;
            margin: 12px 0 4px 0;
        }

        .report-table {
            width: 100%;
            border-collapse: collapse;
        }

        .report-table th,
        .report-table td {
            border: 1px solid #555;
            padding: 3px 4px;
            text-align: center;
            font-size: 8px;
        }

        .report-table th {
            background-color: #e7e7ff;
        }

        .report-table td.name {
            text-align: right;
        }

        .report-table tfoot td {
            background-color: #f2f2f2;
        }

        .no-data {
            text-align: center;
            padding: 10px;
            border: 1px solid #555;
        }
    </style>
</head>
<body>
    @if ($showHeader)
        <table class="header-table">
            <tr>
                <td style="width: 80px">
                    @if ($headerLogos['left'])
                        <img src="{{ $headerLogos['left'] }}" class="header-logo" alt="">
                    @endif
                </td>
                <td class="header-lines">
                    @foreach ($headerLines as $line)
                        <div @class(['first' => $loop->first])>{{ $line !== '' ? $line : "\u{00A0}" }}</div>
                    @endforeach
                </td>
                <td style="width: 80px">
                    @if ($headerLogos['right'])
                        <img src="{{ $headerLogos['right'] }}" class="header-logo" alt="">
                    @endif
                </td>
            </tr>
        </table>
    @endif

    @if ($title !== '')
        <div class="report-title">{{ $title }}</div>
    @endif

    @foreach ($sections as $section)
        <div class="section-title">{{ $section['label'] }} ({{ number_format($section['table']['grand_total']) }})</div>

        @if (! count($section['table']['rows']))
            <div class="no-data">{{ localize('global.general_report_no_data') }}</div>
        @else
            <table class="report-table">
                <thead>
                    <tr>
                        <th rowspan="2">#</th>
                        <th rowspan="2">{{ $section['row_label'] }}</th>
                        @foreach ($section['table']['groups'] as $group)
                            <th colspan="{{ count($group['columns']) }}">{{ $group['title'] }}</th>
                        @endforeach
                        <th rowspan="2">{{ $totalLabel }}</th>
                    </tr>
                    <tr>
                        @foreach ($section['table']['groups'] as $group)
                            @foreach ($group['columns'] as $column)
                                <th>{{ $column['name'] }}</th>
                            @endforeach
                        @endforeach
                    </tr>
                </thead>

                <tbody>
                    @foreach ($section['table']['rows'] as $row)
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="name">{{ $row['name'] ?? $unknownLabel }}</td>
                            @foreach ($section['table']['groups'] as $group)
                                @foreach ($group['columns'] as $column)
                                    <td>{{ $row['cells'][$column['id']] ?? 0 }}</td>
                                @endforeach
                            @endforeach
                            <td>{{ $row['total'] }}</td>
                        </tr>
                    @endforeach
                </tbody>

                <tfoot>
                    <tr>
                        <td></td>
                        <td class="name">{{ $totalLabel }}</td>
                        @foreach ($section['table']['groups'] as $group)
                            @foreach ($group['columns'] as $column)
                                <td>{{ $section['table']['column_totals'][$column['id']] ?? 0 }}</td>
                            @endforeach
                        @endforeach
                        <td>{{ $section['table']['grand_total'] }}</td>
                    </tr>
                </tfoot>
            </table>
        @endif
    @endforeach
</body>
</html>
