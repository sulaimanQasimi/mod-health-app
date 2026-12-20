<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cache lifetime (seconds)
    |--------------------------------------------------------------------------
    | The aggregate queries behind the general report are heavy, so every
    | widget result is cached per filter set. Set to 0 to disable caching.
    | A user can always bypass the cache with the "refresh" button.
    */
    'cache_ttl' => (int) env('GENERAL_REPORT_CACHE_TTL', 300),

    /*
    |--------------------------------------------------------------------------
    | Printable header
    |--------------------------------------------------------------------------
    | Default values of the official header shown above the report. Every line
    | can be overridden from the report filter form without touching code.
    */
    'header' => [
        'left_logo' => 'images/logos/لوگو قومنداني.JPG',
        'right_logo' => 'images/logos/لوگوی جدید وزارت دفاع ملی.png',
        // Small versions for the PDF export: mPDF decodes images at full size,
        // and the 2913x2913 PNG above exhausts PHP's memory.
        'left_logo_pdf' => 'images/logos/command_logo_pdf.jpg',
        'right_logo_pdf' => 'images/logos/mod_logo_pdf.jpg',
        'lines' => [
            'line1' => env('GENERAL_REPORT_HEADER_LINE1', 'امارت اسلامی افغانستان'),
            'line2' => env('GENERAL_REPORT_HEADER_LINE2', 'وزارت دفاع'),
            'line3' => env('GENERAL_REPORT_HEADER_LINE3', 'ستر درستیز'),
            'line4' => env('GENERAL_REPORT_HEADER_LINE4', 'قوماندانیت صحیه'),
            'line5' => env('GENERAL_REPORT_HEADER_LINE5', 'قوماندانی اکادمی علوم طبی'),
            'line6' => env('GENERAL_REPORT_HEADER_LINE6', ''),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Widgets
    |--------------------------------------------------------------------------
    | Order here is the order of display. "label" is a translation key.
    */
    'widgets' => [
        'department' => ['label' => 'global.department_report', 'icon' => 'bx-building'],
        'militery-types' => ['label' => 'global.militery_types', 'icon' => 'bx-user-pin'],
        'hospitalization' => ['label' => 'global.hospitalization', 'icon' => 'bx-bed'],
        'operations' => ['label' => 'global.operations', 'icon' => 'bx-cut'],
        'anesthesias' => ['label' => 'global.anesthesias', 'icon' => 'bx-first-aid'],
        'icus' => ['label' => 'global.icus', 'icon' => 'bx-tv'],
        'under-reviews' => ['label' => 'global.under_review', 'icon' => 'bx-revision'],
        'physiotherapy' => ['label' => 'global.physiotherapy', 'icon' => 'bx-heart'],
        'patient-test-registrations' => ['label' => 'global.patient_test_registrations', 'icon' => 'bx-test-tube'],
        'prescriptions' => ['label' => 'global.prescriptions', 'icon' => 'bx-capsule'],
    ],
];
