<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @php
        $patient = $nursingAssessment->morphable->patient ?? null;
        $patientFullName = trim((string) ($nursingAssessment->patient_name ?: ($patient->name ?? '')));

        $morphable = $nursingAssessment->morphable;
        $departmentName = auth()->user()->department?->name
            ?? $morphable?->department?->name
            ?? $morphable?->appointment?->department?->name
            ?? $morphable?->room?->name
            ?? null;

        $isFilled = function ($value) {
            if (is_bool($value)) {
                return $value;
            }
            if ($value === null) {
                return false;
            }
            if (is_string($value) && trim($value) === '') {
                return false;
            }
            return true;
        };

        $formatDate = function ($value) use ($isFilled) {
            if (! $isFilled($value)) {
                return null;
            }
            try {
                if ($value instanceof \Carbon\Carbon || $value instanceof \DateTimeInterface) {
                    return \Verta($value)->format('Y/m/d');
                }
                return \Verta::parse((string) $value)->format('Y/m/d');
            } catch (\Throwable $e) {
                return (string) $value;
            }
        };

        $formatTime = function ($value) use ($isFilled) {
            if (! $isFilled($value)) {
                return null;
            }
            if ($value instanceof \Carbon\Carbon || $value instanceof \DateTimeInterface) {
                return $value->format('H:i');
            }
            $time = substr((string) $value, 0, 5);
            return $time === '00:00' && trim((string) $value) === '' ? null : $time;
        };

        $checkedLabels = function (array $options) {
            $labels = [];
            foreach ($options as $option) {
                if (! empty($option[0])) {
                    $labels[] = $option[1];
                }
            }
            return $labels ? implode('، ', $labels) : null;
        };

        $recordType = $nursingAssessment->morphable_type === \App\Models\UnderReview::class
            ? localize('global.under_review')
            : localize('global.hospitalization');

        $rowsFromPairs = function (array $pairs) {
            return array_values(array_filter($pairs, function ($pair) {
                return $pair['value'] !== null && $pair['value'] !== '';
            }));
        };
    @endphp
    <title>{{ localize('global.nursing_assessment') }} - {{ $patientFullName }}</title>
    <style>
        @font-face {
            font-family: 'ModFont';
            src: url('{{ asset("assets/fonts/mod_font.ttf") }}') format('truetype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        @page {
            size: A4;
            margin: 8mm;
        }

        body {
            font-family: 'ModFont', 'Arial', sans-serif;
            font-size: 12px;
            line-height: 1.45;
            color: #000;
            background: white;
            direction: rtl;
            text-align: right;
            padding: 12px;
        }

        .header {
            margin-bottom: 12px;
            border-bottom: 2px solid #000;
            padding-bottom: 12px;
        }

        .header-grid {
            display: grid;
            grid-template-columns: 110px 1fr 110px;
            gap: 12px;
            align-items: center;
            min-height: 110px;
        }

        .logo-container {
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100px;
            height: 100px;
        }

        .logo-image {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .text-column {
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            gap: 2px;
        }

        .text-column h2 { font-size: 16px; font-weight: bold; margin: 0; }
        .text-column h4 { font-size: 13px; font-weight: bold; margin: 0; }

        .print-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 8px 0 10px;
            font-size: 12px;
            font-weight: bold;
        }

        .form-title {
            text-align: center;
            font-size: 18px;
            font-weight: bold;
            margin: 0 0 14px;
            padding: 6px 0;
            border: 2px solid #000;
            background: #f3f3f3;
        }

        table.info-table {
            width: 100%;
            border-collapse: collapse;
            border: 2px solid #000;
            margin-bottom: 10px;
        }

        table.info-table th,
        table.info-table td {
            border: 1px solid #000;
            padding: 6px 8px;
            vertical-align: middle;
            font-size: 11px;
        }

        table.info-table th {
            background: #f0f0f0;
            font-weight: bold;
            white-space: nowrap;
            text-align: center;
            width: 14%;
        }

        table.info-table td {
            text-align: right;
        }

        table.info-table td.center {
            text-align: center;
        }

        .section-head {
            background: #e8e8e8;
            font-weight: bold;
            text-align: center;
            font-size: 12px;
        }

        .checks {
            display: flex;
            flex-wrap: wrap;
            gap: 10px 16px;
            align-items: center;
        }

        .check-item { white-space: nowrap; }

        .print-button {
            position: fixed;
            top: 16px;
            left: 16px;
            background: #000;
            color: #fff;
            border: none;
            padding: 8px 16px;
            cursor: pointer;
            font-size: 13px;
            z-index: 1000;
        }

        @media print {
            body { padding: 0; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <button type="button" class="print-button no-print" onclick="window.print()">
        {{ localize('global.print') }}
    </button>

    <div class="print-container">
        <div class="header">
            <div class="header-grid">
                <div class="logo-container">
                    <img src="{{ asset('images/logos/لوگو قومنداني.JPG') }}" alt="Hospital Logo" class="logo-image">
                </div>
                <div class="text-column">
                    <h2>امارت اسلامی افغانستان</h2>
                    <h4>وزارت دفاع</h4>
                    <h4>ستـــــــــــــردرستیــــــــــــز</h4>
                    <h4>قوماندانیت صحیه</h4>
                    <h4>قوماندانی اکادمی علوم طبی</h4>
                    @if($departmentName)
                        <h4>{{ $departmentName }}</h4>
                    @endif
                </div>
                <div class="logo-container">
                    <img src="{{ asset('images/logos/لوگوی جدید وزارت دفاع ملی.png') }}" alt="Ministry Logo" class="logo-image">
                </div>
            </div>
        </div>

        <div class="print-meta">
            <span>{{ localize('global.date') }}: {{ \Morilog\Jalali\Jalalian::now()->format('Y/m/d') }}</span>
            <span>{{ localize('global.time') }}: {{ now()->format('h:i A') }}</span>
        </div>

        <div class="form-title">{{ localize('global.nursing_assessment') }}</div>

        @php
            $identityRows = $rowsFromPairs([
                ['label' => localize('global.patient_name'), 'value' => $isFilled($patientFullName) ? $patientFullName : null],
                ['label' => localize('global.nurse'), 'value' => $nursingAssessment->nurse->full_name ?? null],
                ['label' => localize('global.record_type'), 'value' => $recordType],
            ]);

            $admissionRows = $rowsFromPairs([
                ['label' => localize('global.time'), 'value' => $formatTime($nursingAssessment->admitted_from_time)],
                ['label' => localize('global.date'), 'value' => $formatDate($nursingAssessment->admitted_from_date)],
                ['label' => localize('global.admitted_from'), 'value' => $checkedLabels([
                    [$nursingAssessment->admitted_from_emergency, localize('global.emergency')],
                    [$nursingAssessment->admitted_from_hospital, localize('global.hospital')],
                    [$nursingAssessment->admitted_from_family_member, localize('global.family_member')],
                ])],
                ['label' => localize('global.chief_complaint'), 'value' => $isFilled($nursingAssessment->chief_complaint) ? $nursingAssessment->chief_complaint : null],
                ['label' => localize('global.information_provided_by'), 'value' => $checkedLabels([
                    [$nursingAssessment->information_provided_by_patient, localize('global.patient')],
                    [$nursingAssessment->information_provided_by_family_member, localize('global.family_member')],
                ])],
            ]);

            $vitalRows = $rowsFromPairs([
                ['label' => localize('global.blood_pressure'), 'value' => $isFilled($nursingAssessment->blood_pressure) ? $nursingAssessment->blood_pressure : null],
                ['label' => localize('global.pulse_rate'), 'value' => $isFilled($nursingAssessment->pulse_rate) ? $nursingAssessment->pulse_rate : null],
                ['label' => localize('global.respiratory_rate'), 'value' => $isFilled($nursingAssessment->respiratory_rate) ? $nursingAssessment->respiratory_rate : null],
                ['label' => localize('global.temperature'), 'value' => $isFilled($nursingAssessment->temperature) ? $nursingAssessment->temperature : null],
                ['label' => localize('global.oxygen_saturation'), 'value' => $isFilled($nursingAssessment->oxygen_saturation) ? $nursingAssessment->oxygen_saturation : null],
                ['label' => localize('global.weight'), 'value' => $isFilled($nursingAssessment->weight) ? $nursingAssessment->weight : null],
                ['label' => localize('global.height'), 'value' => $isFilled($nursingAssessment->height) ? $nursingAssessment->height : null],
                ['label' => localize('global.bmi'), 'value' => $isFilled($nursingAssessment->bmi) ? $nursingAssessment->bmi : null],
            ]);

            $pregnancyRows = $rowsFromPairs([
                ['label' => localize('global.pregnancy'), 'value' => $checkedLabels([
                    [$nursingAssessment->pregnancy_yes, localize('global.yes')],
                    [$nursingAssessment->pregnancy_no, localize('global.not')],
                ])],
                ['label' => localize('global.pregnancy_age'), 'value' => $isFilled($nursingAssessment->pregnancy_age) ? $nursingAssessment->pregnancy_age : null],
            ]);

            $historyRows = $rowsFromPairs([
                ['label' => localize('global.underlying_disease'), 'value' => $checkedLabels([
                    [$nursingAssessment->underlying_disease_yes, localize('global.yes')],
                    [$nursingAssessment->underlying_disease_no, localize('global.not')],
                    [$nursingAssessment->underlying_disease_dm, 'DM'],
                    [$nursingAssessment->underlying_disease_ht, 'HT'],
                ])],
                ['label' => localize('global.other'), 'value' => $isFilled($nursingAssessment->underlying_disease_other) ? $nursingAssessment->underlying_disease_other : null],
                ['label' => localize('global.hospitalization_history'), 'value' => $checkedLabels([
                    [$nursingAssessment->hospitalization_history_yes, localize('global.yes')],
                    [$nursingAssessment->hospitalization_history_no, localize('global.not')],
                ])],
                ['label' => localize('global.hospitalization_history').' - '.localize('global.reasons'), 'value' => $isFilled($nursingAssessment->hospitalization_history_reasons) ? $nursingAssessment->hospitalization_history_reasons : null],
                ['label' => localize('global.surgical_history'), 'value' => $checkedLabels([
                    [$nursingAssessment->surgical_history_yes, localize('global.yes')],
                    [$nursingAssessment->surgical_history_no, localize('global.not')],
                ])],
                ['label' => localize('global.surgical_history').' - '.localize('global.reasons'), 'value' => $isFilled($nursingAssessment->surgical_history_reasons) ? $nursingAssessment->surgical_history_reasons : null],
                ['label' => localize('global.allergy_history'), 'value' => $checkedLabels([
                    [$nursingAssessment->allergy_history_yes, localize('global.yes')],
                    [$nursingAssessment->allergy_history_no, localize('global.not')],
                    [$nursingAssessment->allergy_history_food, localize('global.food')],
                ])],
                ['label' => localize('global.others'), 'value' => $isFilled($nursingAssessment->allergy_history_others) ? $nursingAssessment->allergy_history_others : null],
            ]);

            $painRows = $rowsFromPairs([
                ['label' => localize('global.pain_assessment'), 'value' => $checkedLabels([
                    [$nursingAssessment->pain_no, localize('global.not')],
                    [$nursingAssessment->pain_yes, localize('global.yes')],
                ])],
                ['label' => localize('global.pain_location'), 'value' => $isFilled($nursingAssessment->pain_location) ? $nursingAssessment->pain_location : null],
                ['label' => localize('global.pain_intensity_score'), 'value' => $isFilled($nursingAssessment->pain_intensity_score) ? $nursingAssessment->pain_intensity_score : null],
            ]);

            $adminRows = $rowsFromPairs([
                ['label' => localize('global.assessment_initiated_by_rn'), 'value' => $isFilled($nursingAssessment->assessment_initiated_by_rn) ? $nursingAssessment->assessment_initiated_by_rn : null],
                ['label' => localize('global.date'), 'value' => $formatDate($nursingAssessment->assessment_initiated_by_date)],
                ['label' => localize('global.time'), 'value' => $formatTime($nursingAssessment->assessment_initiated_by_time)],
                ['label' => localize('global.patient_age'), 'value' => $isFilled($nursingAssessment->patient_age) ? $nursingAssessment->patient_age : null],
                ['label' => localize('global.file_number'), 'value' => $isFilled($nursingAssessment->file_number) ? $nursingAssessment->file_number : null],
                ['label' => 'HN', 'value' => $isFilled($nursingAssessment->hn) ? $nursingAssessment->hn : null],
                ['label' => 'SN', 'value' => $isFilled($nursingAssessment->sn) ? $nursingAssessment->sn : null],
                ['label' => localize('global.assessment_initiated_by_nurse'), 'value' => $isFilled($nursingAssessment->assessment_initiated_by_nurse) ? $nursingAssessment->assessment_initiated_by_nurse : null],
            ]);
        @endphp

        @if(count($identityRows))
            <table class="info-table">
                @foreach(array_chunk($identityRows, 3) as $chunk)
                    <tr>
                        @foreach($chunk as $item)
                            <th>{{ $item['label'] }}</th>
                            <td>{{ $item['value'] }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </table>
        @endif

        @foreach([
            localize('global.admission_details') => $admissionRows,
            localize('global.vital_signs') => $vitalRows,
            localize('global.pregnancy') => $pregnancyRows,
            localize('global.medical_history') => $historyRows,
            localize('global.pain_assessment') => $painRows,
            localize('global.administrative_details') => $adminRows,
        ] as $sectionTitle => $sectionRows)
            @if(count($sectionRows))
                <table class="info-table">
                    <tr>
                        <th colspan="6" class="section-head">{{ $sectionTitle }}</th>
                    </tr>
                    @foreach(array_chunk($sectionRows, 3) as $chunk)
                        <tr>
                            @foreach($chunk as $item)
                                <th>{{ $item['label'] }}</th>
                                <td>{{ $item['value'] }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            @endif
        @endforeach
    </div>

    <script>
        window.addEventListener('load', function () {
            setTimeout(function () {
                window.focus();
                window.print();
            }, 300);
        });
    </script>
</body>
</html>
