<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ localize('global.payment_receipt') }}</title>
    <style>
        :root {
            --ink: #0f172a;
            --muted: #64748b;
            --line: #cbd5e1;
            --soft: #f8fafc;
            --accent: #0f766e;
            --accent-soft: #ccfbf1;
        }

        * { box-sizing: border-box; }

        @page {
            size: A5;
            margin: 10mm;
        }

        html, body {
            margin: 0;
            padding: 0;
            background: #e2e8f0;
            color: var(--ink);
            font-family: Tahoma, "Segoe UI", Arial, sans-serif;
        }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 20px 16px 28px;
        }

        .toolbar {
            width: min(100%, 520px);
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            justify-content: center;
            margin-bottom: 14px;
        }

        .toolbar button {
            appearance: none;
            border: 0;
            border-radius: 999px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
        }

        .toolbar .print {
            background: var(--accent);
            color: #fff;
        }

        .toolbar .close {
            background: #fff;
            color: var(--ink);
            border: 1px solid var(--line);
        }

        .slip {
            width: min(100%, 520px);
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 18px 40px rgba(15, 23, 42, 0.12);
        }

        .slip-header {
            background: linear-gradient(135deg, #0f766e 0%, #0e7490 55%, #155e75 100%);
            color: #fff;
            padding: 22px 22px 18px;
            text-align: center;
        }

        .slip-header .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.16);
            font-size: 11px;
            letter-spacing: 0.04em;
            margin-bottom: 10px;
        }

        .slip-header h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
        }

        .slip-header .uuid {
            margin-top: 10px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: 11px;
            letter-spacing: 0.02em;
            word-break: break-all;
            opacity: 0.92;
            background: rgba(0, 0, 0, 0.16);
            border-radius: 10px;
            padding: 8px 10px;
        }

        .slip-body {
            padding: 18px 20px 22px;
        }

        .meta {
            display: grid;
            gap: 8px;
            margin-bottom: 16px;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            padding: 10px 12px;
            border-radius: 12px;
            background: var(--soft);
            border: 1px solid #e2e8f0;
        }

        .meta-row .label {
            color: var(--muted);
            font-size: 12px;
            white-space: nowrap;
        }

        .meta-row .value {
            font-size: 13px;
            font-weight: 700;
            text-align: left;
            word-break: break-word;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 12px;
            overflow: hidden;
            border: 1px solid var(--line);
            border-radius: 12px;
        }

        th, td {
            padding: 10px 12px;
            text-align: center;
            border-bottom: 1px solid #e2e8f0;
        }

        th {
            background: var(--accent-soft);
            color: #115e59;
            font-weight: 800;
        }

        tr:last-child td {
            border-bottom: 0;
        }

        td.desc {
            text-align: right;
            font-weight: 600;
        }

        td.amount {
            font-variant-numeric: tabular-nums;
            font-weight: 700;
            white-space: nowrap;
        }

        .total {
            margin-top: 16px;
            border-radius: 14px;
            background: linear-gradient(135deg, #ecfdf5, #f0fdfa);
            border: 1px solid #99f6e4;
            padding: 14px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }

        .total .label {
            font-size: 13px;
            color: #0f766e;
            font-weight: 700;
        }

        .total .value {
            font-size: 22px;
            font-weight: 800;
            font-variant-numeric: tabular-nums;
            color: #134e4a;
        }

        .footer-note {
            margin-top: 14px;
            text-align: center;
            color: var(--muted);
            font-size: 11px;
        }

        @media print {
            html, body {
                background: #fff;
                min-height: auto;
            }

            body {
                padding: 0;
                display: block;
            }

            .toolbar {
                display: none !important;
            }

            .slip {
                width: 100%;
                max-width: none;
                border: 1px solid #111;
                border-radius: 0;
                box-shadow: none;
            }

            .slip-header {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" class="print" onclick="window.print()">{{ localize('global.print') }}</button>
        <button type="button" class="close" onclick="window.close()">{{ localize('global.close') }}</button>
    </div>

    <article class="slip">
        <header class="slip-header">
            <div class="eyebrow">{{ localize('global.payment_receipt') }}</div>
            <h1>{{ localize('global.payment_receipt') }}</h1>
            <div class="uuid">{{ $receipt->uuid }}</div>
        </header>

        <div class="slip-body">
            <div class="meta">
                <div class="meta-row">
                    <span class="label">{{ localize('global.patient_name') }}</span>
                    <span class="value">{{ $snapshot['patient_name'] ?? '—' }}</span>
                </div>
                <div class="meta-row">
                    <span class="label">{{ localize('global.branch') }}</span>
                    <span class="value">{{ $snapshot['branch_name'] ?? '—' }}</span>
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
            </div>

            @if (!empty($snapshot['items']))
                <table>
                    <thead>
                        <tr>
                            <th>{{ localize('global.description') }}</th>
                            <th>{{ localize('global.price') }}</th>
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
                <span class="value">
                    {{ number_format((float) ($snapshot['amount'] ?? $receipt->payment?->amount ?? 0), 2) }}
                </span>
            </div>

            <div class="footer-note">
                {{ $snapshot['invoice_uuid'] ?? '' }}
            </div>
        </div>
    </article>

    <script>
        (function () {
            var printed = false;

            function triggerPrint() {
                if (printed) return;
                printed = true;
                window.print();
            }

            window.addEventListener('load', function () {
                setTimeout(triggerPrint, 300);
            });

            window.addEventListener('afterprint', function () {
                // Keep the slip open so cashiers can reprint if needed.
            });
        })();
    </script>
</body>
</html>
