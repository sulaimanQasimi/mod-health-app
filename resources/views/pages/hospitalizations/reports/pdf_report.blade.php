<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>{{ localize('global.hospitalizations_report_title') }}</title>
    <style type="text/css">
        body,
        body * {
            font-family: persian_font, DejaVu Sans, sans-serif !important;
            font-weight: normal !important;
        }

        body {
            direction: rtl;
            text-align: right;
            margin: 0;
            padding: 20px;
            background-color: #fff;
        }

        .header {
            text-align: center;
            margin-bottom: 24px;
            border-bottom: 2px solid #333;
            padding-bottom: 16px;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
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

        .header h1 {
            color: #333;
            margin: 0;
            font-size: 22px;
        }

        .header p {
            color: #666;
            margin: 5px 0 0 0;
            font-size: 12px;
        }

        #print_excel_table {
            border-collapse: collapse;
            width: 100%;
            direction: rtl;
            font-size: 11px;
        }

        #print_excel_table td,
        #print_excel_table th {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: center;
        }

        #print_excel_table tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        #print_excel_table th {
            padding-top: 10px;
            padding-bottom: 10px;
            text-align: center;
            background-color: #c2bfbf;
            color: rgb(34, 33, 33);
        }
    </style>
</head>

<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 15%; text-align: right;">
                    <img src="{{ public_path('images/logos/لوگو قومنداني.JPG') }}" alt="Logo" class="logo-image">
                </td>
                <td style="width: 70%; text-align: center;">
                    <h1>{{ localize('global.hospitalizations_report_title') }}</h1>
                    <p>{{ localize('global.generated_on') }}: {{ now()->format('Y/m/d H:i:s') }}</p>
                </td>
                <td style="width: 15%; text-align: left;">
                    <img src="{{ public_path('images/logos/لوگوی جدید وزارت دفاع ملی.png') }}" alt="Logo" class="logo-image">
                </td>
            </tr>
        </table>
    </div>

    <div class="col-md-12 mt-2">
        <table class="table" id="print_excel_table">
            <thead>
                <tr>
                    <th>{{ localize('global.number') }}</th>
                    <th>{{ localize('global.patient_name') }}</th>
                    <th>{{ localize('global.department') }}</th>
                    <th>{{ localize('global.room') }}</th>
                    <th>{{ localize('global.discharge_status') }}</th>
                    <th>{{ localize('global.doctor_name') }}</th>
                    <th>{{ localize('global.branch') }}</th>
                    <th>{{ localize('global.hospitalization_date') }}</th>
                    <th>{{ localize('global.discharge_date') }}</th>
                </tr>
            </thead>
            <tbody class="table-border-bottom-0">
                @foreach ($items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item->patient_name }}</td>
                        <td>{{ $item->department_name }}</td>
                        <td>{{ $item->room_name }}</td>
                        <td>{{ $item->discharge_status }}</td>
                        <td>{{ $item->doctor_name }}</td>
                        <td>{{ $item->branch_name }}</td>
                        <td>{{ $item->jalali_created_at }}</td>
                        <td>{{ $item->jalali_discharged_at }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</body>

</html>
