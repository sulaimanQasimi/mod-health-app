<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ localize('global.payment_receipt') }}</title>
    <style>
        * {
            box-sizing: border-box;
        }

        @page {
            size: 80mm auto;
            margin: 3mm;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #fff;
            color: #000;
            font-family: Tahoma, Arial, sans-serif;
            font-size: 12px;
            line-height: 1.5;
        }

        body {
            padding: 12px;
        }

        .toolbar {
            width: 80mm;
            max-width: 100%;
            margin: 0 auto 12px;
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .toolbar button {
            appearance: none;
            border: 1px solid #000;
            background: #fff;
            color: #000;
            padding: 8px 14px;
            font-size: 12px;
            font-weight: 700;
            font-family: inherit;
            cursor: pointer;
        }

        .toolbar .print {
            background: #000;
            color: #fff;
        }

        .receipt {
            width: 80mm;
            max-width: 100%;
            margin: 0 auto;
            background: #fff;
            color: #000;
        }

        .receipt-header {
            text-align: center;
            padding-bottom: 10px;
            margin-bottom: 10px;
            border-bottom: 1px dashed #000;
        }

        .receipt-title {
            margin: 0;
            font-size: 16px;
            font-weight: 700;
        }

        .receipt-subtitle {
            margin-top: 4px;
            font-size: 11px;
        }

        .receipt-id {
            margin-top: 8px;
            font-size: 10px;
            word-break: break-all;
            border: 1px solid #000;
            padding: 4px 6px;
            display: inline-block;
            max-width: 100%;
        }

        .meta {
            margin-bottom: 10px;
            padding-bottom: 10px;
            border-bottom: 1px dashed #000;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 10px;
            padding: 2px 0;
        }

        .meta-row .label {
            flex: 0 0 auto;
            font-weight: 700;
        }

        .meta-row .value {
            text-align: left;
            word-break: break-word;
        }

        .items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .items th,
        .items td {
            padding: 6px 0;
            vertical-align: top;
            border-bottom: 1px dashed #000;
        }

        .items th {
            font-size: 11px;
            font-weight: 700;
            border-bottom: 1px solid #000;
        }

        .items th.desc,
        .items td.desc {
            text-align: right;
        }

        .items th.amount,
        .items td.amount {
            text-align: left;
            white-space: nowrap;
            padding-right: 8px;
        }

        .total {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            gap: 10px;
            padding: 8px 0;
            border-top: 1px solid #000;
            border-bottom: 3px double #000;
            font-weight: 700;
        }

        .total .label {
            font-size: 12px;
        }

        .total .value {
            font-size: 16px;
            white-space: nowrap;
        }

        .footer-note {
            margin-top: 10px;
            text-align: center;
            font-size: 10px;
            word-break: break-all;
        }

        .footer-note:empty {
            display: none;
        }

        @media print {
            html,
            body {
                background: #fff;
            }

            body {
                padding: 0;
            }

            .toolbar {
                display: none !important;
            }

            .receipt {
                width: 100%;
                max-width: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="print" onclick="window.print()">{{ localize('global.print') }}</button>
        <button type="button" class="close" onclick="window.close()">{{ localize('global.close') }}</button>
    </div>

    <main class="receipt">
        <header class="receipt-header">
            <h1 class="receipt-title">{{ localize('global.payment_receipt') }}</h1>
            <div class="receipt-subtitle">{{ $snapshot['branch_name'] ?? config('app.name') }}</div>
            <div class="receipt-id">{{ $receipt->uuid }}</div>
        </header>

        <section class="meta">
            <div class="meta-row">
                <span class="label">{{ localize('global.patient_name') }}</span>
                <span class="value">{{ $snapshot['patient_name'] ?? '—' }}</span>
            </div>
            <div class="meta-row">
                <span class="label">{{ localize('global.department') }}</span>
                <span class="value">{{ $snapshot['department_name'] ?? '—' }}</span>
            </div>
            <div class="meta-row">
                <span class="label">{{ localize('global.payment_method') }}</span>
                <span class="value">{{ $snapshot['method'] ?? 'cash' }}</span>
            </div>
            <div class="meta-row">
                <span class="label">{{ localize('global.paid_at') }}</span>
                <span class="value">{{ $snapshot['paid_at'] ?? '—' }}</span>
            </div>
        </section>

        @if (!empty($snapshot['items']))
            <table class="items">
                <thead>
                    <tr>
                        <th class="desc">{{ localize('global.description') }}</th>
                        <th class="amount">{{ localize('global.price') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($snapshot['items'] as $item)
                        <tr>
                            <td class="desc">{{ $item['description'] ?? '—' }}</td>
                            <td class="amount">{{ number_format((float) ($item['amount'] ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        <div class="total">
            <span class="label">{{ localize('global.paid_amount') }}</span>
            <span class="value">{{ number_format((float) ($snapshot['amount'] ?? $receipt->payment?->amount ?? 0), 2) }}</span>
        </div>

        <div class="footer-note">{{ $snapshot['invoice_uuid'] ?? '' }}</div>
    </main>

    <script>
        (function () {
            var printed = false;

            function triggerPrint() {
                if (printed) {
                    return;
                }

                printed = true;
                window.print();
            }

            window.addEventListener('load', function () {
                setTimeout(triggerPrint, 300);
            });
        })();
    </script>
</body>
</html>
