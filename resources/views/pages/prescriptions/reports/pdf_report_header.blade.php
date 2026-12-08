<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <style type="text/css">
        body,
        body * {
            font-family: persian_font, DejaVu Sans, sans-serif !important;
            font-weight: normal !important;
        }

        body {
            direction: rtl;
            text-align: right;
        }

        .header {
            width: 100%;
            margin-bottom: 16px;
            border-bottom: 2px solid #333;
            padding-bottom: 12px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            border: none;
            vertical-align: middle;
            padding: 4px;
        }

        .logo-image {
            width: 70px;
            height: 70px;
            object-fit: contain;
        }

        .header-title {
            text-align: center;
        }

        .header-title h3 {
            margin: 0 0 4px 0;
            font-size: 16px;
        }

        .header-title p {
            margin: 0;
            font-size: 11px;
            color: #555;
        }

        .department-summary {
            margin-bottom: 16px;
            border-collapse: collapse;
            width: 100%;
            direction: rtl;
            font-size: 10px;
        }

        .department-summary td,
        .department-summary th {
            border: 1px solid #ddd;
            padding: 6px;
            text-align: center;
        }

        .department-summary th {
            background-color: #e7e7ff;
            color: #333;
        }

        #print_excel_table {
            border-collapse: collapse;
            width: 100%;
            direction: rtl;
            font-size: 9px;
        }

        #print_excel_table td,
        #print_excel_table th {
            border: 1px solid #ddd;
            padding: 5px;
            text-align: center;
        }

        #print_excel_table tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        #print_excel_table th {
            background-color: #e0e0e0;
            color: #333;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 15%; text-align: right;">
                    <img src="{{ public_path('images/logos/command_logo_pdf.jpg') }}" alt="Logo" class="logo-image">
                </td>
                <td style="width: 70%;" class="header-title">
                    <h3>{{ localize('global.prescriptions_report_title') }}</h3>
                    <p>{{ localize('global.date') }}: {{ verta()->format('Y/m/d H:i') }}</p>
                </td>
                <td style="width: 15%; text-align: left;">
                    <img src="{{ public_path('images/logos/mod_logo_pdf.jpg') }}" alt="Logo" class="logo-image">
                </td>
            </tr>
        </table>
    </div>

    @if (! empty($departmentCounts))
        <h4 style="text-align: center; margin: 0 0 8px 0; font-size: 12px;">
            {{ localize('global.prescriptions_by_department') }}
        </h4>
        <table class="department-summary">
            <thead>
                <tr>
                    <th>{{ localize('global.department') }}</th>
                    <th>{{ localize('global.count') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($departmentCounts as $dept)
                    <tr>
                        <td>{{ $dept['name'] }}</td>
                        <td>{{ $dept['count'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <table id="print_excel_table">
        <thead>
            <tr>
                <th>{{ localize('global.number') }}</th>
                <th>{{ localize('global.patient_name') }}</th>
                <th>{{ localize('global.father_name') }}</th>
                <th>{{ localize('global.patient_id_card') }}</th>
                <th>{{ localize('global.doctor_name') }}</th>
                <th>{{ localize('global.department') }}</th>
                <th>{{ localize('global.branch') }}</th>
                <th>{{ localize('global.pharmacy') }}</th>
                <th>{{ localize('global.processed_by') }}</th>
                <th>{{ localize('global.date') }}</th>
                <th>{{ localize('global.status') }}</th>
            </tr>
        </thead>
        <tbody>
