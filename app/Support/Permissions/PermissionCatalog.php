<?php

namespace App\Support\Permissions;

/**
 * Canonical Spatie permission inventory: Model.{Show,Create,Edit,Delete[,Restore,Force-delete]} + specials.
 * Parent rows are Model names only (tree grouping); never authorize against the bare Model name.
 */
final class PermissionCatalog
{
    public const CRUD = ['Show', 'Create', 'Edit', 'Delete'];

    public const SOFT_DELETE = ['Restore', 'Force-delete'];

    /**
     * @return array<string, array{
     *   label_dr: string,
     *   label_pa: ?string,
     *   crud: bool,
     *   soft_delete: bool,
     *   specials: array<string, array{0: string, 1: ?string}>
     * }>
     */
    public static function models(): array
    {
        return [
            // Settings / admin
            'Settings' => self::entry('تنظیمات', null, false, false, [
                'Show' => ['نمایش تنظیمات', null],
            ]),
            'User' => self::entry('کاربر', null, true, false, [
                'Deactivate' => ['غیرفعال‌سازی کاربر', null],
            ]),
            'Role' => self::entry('نقش', null, true, false),
            'Permission' => self::entry('مجوز', null, true, false),
            'Recipient' => self::entry('دریافت‌کننده', null, true, false),
            'RecipientPart' => self::entry('بخش دریافت‌کننده', null, true, false),
            'Relation' => self::entry('نسبت', null, true, false),
            'Unit' => self::entry('واحد', null, true, false),
            'Department' => self::entry('دیپارتمنت', null, true, false),
            'Section' => self::entry('بخش', null, true, false),
            'Floor' => self::entry('منزل', null, true, false),
            'Room' => self::entry('اطاق', null, true, false),
            'Bed' => self::entry('بستر', null, true, false),
            'Branch' => self::entry('شعبه', null, true, false),
            'Category' => self::entry('کتگوری', null, true, false),
            'MiliteryType' => self::entry('نوع نظامی', null, true, false),
            'Report' => self::entry('گزارشات', null, false, false, [
                'Show' => ['نمایش گزارشات', null],
            ]),

            // Reception / clinical core
            'Reception' => self::entry('پذیرش', null, false, false, [
                'Show' => ['نمایش پذیرش', null],
            ]),
            'Patient' => self::entry('مریض', null, true, true, [
                'Print-card' => ['چاپ کارت مریض', null],
                'Upload-image' => ['آپلود تصویر مریض', null],
                'Access-vip' => ['دسترسی VIP', null],
            ]),
            'Appointment' => self::entry('نوبت / ویزیت', null, true, true, [
                'Print-barcode' => ['چاپ بارکد نوبت', null],
                'Update-status' => ['تغییر وضعیت نوبت', null],
                'Show-own' => ['نمایش ویزیت‌های خود', null],
                'Refer-to-doctor' => ['ارجاع به داکتر دیگر', null],
                'Refer-to-icu' => ['ارجاع به ICU', null],
                'Refer-to-pacu' => ['ارجاع به PACU', null],
                'Refer-to-anesthesia' => ['ارجاع به انستیزی', null],
            ]),
            'Prescription' => self::entry('نسخه', null, true, false, [
                'Deliver' => ['تحویل نسخه', null],
            ]),
            'Consultation' => self::entry('مشاوره', null, true, false, [
                'Show-own' => ['نمایش مشاوره‌های خود', null],
            ]),
            'Diagnosis' => self::entry('تشخیص', null, true, false),
            'Advice' => self::entry('توصیه', null, true, false),
            'Doctor' => self::entry('داکتر', null, true, true),
            'Disease' => self::entry('بیماری', null, true, false),
            'ForeignCountryReferral' => self::entry('ارجاع به خارج', null, true, false),

            'UnderReview' => self::entry('تحت نظر', null, true, false, [
                'Visit-edit' => ['ویرایش ویزیت تحت نظر', null],
                'Visit-delete' => ['حذف ویزیت تحت نظر', null],
            ]),
            'Hospitalization' => self::entry('بستری', null, true, false, [
                'Manage-rooms' => ['مدیریت اطاق‌های بستری', null],
                'Food-create' => ['ثبت غذای بستری', null],
                'Food-edit' => ['ویرایش غذای بستری', null],
                'Food-delete' => ['حذف غذای بستری', null],
            ]),
            'Icu' => self::entry('ICU', null, true, false, [
                'Edit-progress' => ['ویرایش پیشرفت روزانه ICU', null],
                'Procedure-show' => ['نمایش پروسیجر ICU', null],
                'Procedure-edit' => ['ویرایش پروسیجر ICU', null],
                'Procedure-delete' => ['حذف پروسیجر ICU', null],
            ]),
            'Pacu' => self::entry('PACU', null, true, false),
            'Anesthesia' => self::entry('انستیزی', null, true, false),
            'Operation' => self::entry('عملیه', null, true, false),
            'OperationType' => self::entry('نوع عملیه', null, true, false),
            'ProcedureType' => self::entry('نوع پروسیجر', null, true, false),
            'IcuProcedureType' => self::entry('نوع پروسیجر ICU', null, true, false),
            'FoodType' => self::entry('نوع غذا', null, true, false),

            // Labs
            'Lab' => self::entry('لابراتوار', null, true, false, [
                'Print-report' => ['چاپ گزارش لابراتوار', null],
                'Register-tests' => ['ثبت تست مریض', null],
                'Manage-tests' => ['مدیریت تست‌ها', null],
                'Manage-categories' => ['مدیریت کتگوری تست', null],
                'Manage-parameters' => ['مدیریت پارامتر تست', null],
                'Manage-results' => ['مدیریت نتایج تست', null],
                'View-all-sections' => ['نمایش همه بخش‌های لابراتوار', null],
            ]),
            'LabType' => self::entry('نوع لابراتوار', null, true, false),
            'LabItem' => self::entry('آیتم لابراتوار', null, true, false),
            'Laboratory' => self::entry('سیستم لابراتوار', null, true, false),
            'TestType' => self::entry('نوع تست', null, false, false, [
                'Show' => ['نمایش نوع تست', null],
            ]),

            // Blood / prosthetics
            'BloodBank' => self::entry('بانک خون', null, false, false, [
                'Show' => ['نمایش بانک خون', null],
                'Manage-inventory' => ['مدیریت موجودی خون', null],
                'Issue' => ['صدور خون', null],
                'Receive' => ['دریافت واحد خون', null],
                'Request-show' => ['نمایش درخواست خون', null],
                'Request-create' => ['ایجاد درخواست خون', null],
                'Request-delete' => ['حذف درخواست خون', null],
            ]),
            'Prosthetics' => self::entry('پروتز', null, false, false, [
                'Show' => ['نمایش پروتز', null],
                'Manage-catalog' => ['مدیریت کتالوگ پروتز', null],
                'Manage-stock' => ['مدیریت موجودی پروتز', null],
            ]),

            // Pharmacy / depot / medicines
            'Pharmacy' => self::entry('دواخانه', null, true, false, [
                'Manage-users' => ['مدیریت کاربران دواخانه', null],
            ]),
            'Depot' => self::entry('گدام', null, true, false, [
                'Report-export' => ['صادرات گزارش گدام', null],
                'Transaction-show' => ['نمایش معاملات گدام', null],
                'Transaction-create' => ['ایجاد معامله گدام', null],
                'Request-create' => ['ایجاد درخواست گدام', null],
                'Request-approve' => ['تایید درخواست گدام', null],
                'Request-fulfill' => ['اجرای درخواست گدام', null],
                'Transfer-to-pharmacy' => ['انتقال گدام به دواخانه', null],
                'Transfer-to-depot' => ['انتقال گدام به گدام', null],
            ]),
            'Medicine' => self::entry('ادویه', null, true, false),
            'MedicineType' => self::entry('نوع ادویه', null, true, false),
            'MedicineUsageType' => self::entry('نوع مصرف ادویه', null, true, false),

            // Nursing / vitals
            'Nurse' => self::entry('نرس', null, true, true),
            'NurseNote' => self::entry('یادداشت نرس', null, true, true),
            'NursingAssessment' => self::entry('ارزیابی پرستاری', null, true, true, [
                'Print' => ['چاپ ارزیابی پرستاری', null],
            ]),
            'NutritionCare' => self::entry('مراقبت تغذیه‌ای', null, true, true),
            'DiabetesChart' => self::entry('چارت دیابت', null, true, true),
            'VitalSign' => self::entry('علامات حیاتی', null, true, true),
            'VitalSignType' => self::entry('نوع علامات حیاتی', null, true, true),
            'VitalSignSchedule' => self::entry('جدول علامات حیاتی', null, true, true),
            'MedicationAdministrationRecord' => self::entry('ثبت تجویز دوا', null, true, true),
            'PrescriptionStock' => self::entry('موجودی نسخه', null, true, false),

            // Physiotherapy / specialties
            'Physiotherapy' => self::entry('فیزیوتراپی', null, false, false, [
                'Show' => ['نمایش فیزیوتراپی', null],
                'Show-reports' => ['گزارش فیزیوتراپی', null],
            ]),
            'PhysiotherapyType' => self::entry('نوع فیزیوتراپی', null, true, false),
            'PhysiotherapyProcedure' => self::entry('پروسیجر فیزیوتراپی', null, true, false, [
                'Show-own' => ['نمایش پروسیجرهای خود', null],
            ]),
            'OphthalmologyRegistration' => self::entry('ثبت چشم', null, true, false, [
                'Access' => ['دسترسی بخش چشم', null],
                'Change-status' => ['تغییر وضعیت ثبت چشم', null],
                'Upload-images' => ['آپلود تصاویر چشم', null],
            ]),
            'DentistRegistration' => self::entry('ثبت دندان', null, true, false, [
                'Access' => ['دسترسی بخش دندان', null],
            ]),
            'NephrologyRegistration' => self::entry('ثبت نفرولوژی', null, false, false, [
                'Access' => ['دسترسی بخش نفرولوژی', null],
            ]),

            // Finance
            'Finance' => self::entry('مالی', null, false, false, [
                'Show' => ['دسترسی مالی', null],
                'Manage' => ['مدیریت مالی', null],
            ]),
            'Invoice' => self::entry('بل', null, false, false, [
                'Pay' => ['تادیه بل', null],
            ]),
            'FinanceCounter' => self::entry('صندوق مالی', null, true, false, [
                'Assign' => ['انتساب صندوق به کاربر', null],
            ]),
        ];
    }

    /**
     * @param  array<string, array{0: string, 1: ?string}>  $specials
     * @return array{label_dr: string, label_pa: ?string, crud: bool, soft_delete: bool, specials: array<string, array{0: string, 1: ?string}>}
     */
    private static function entry(
        string $labelDr,
        ?string $labelPa,
        bool $crud = true,
        bool $softDelete = false,
        array $specials = [],
    ): array {
        return [
            'label_dr' => $labelDr,
            'label_pa' => $labelPa,
            'crud' => $crud,
            'soft_delete' => $softDelete,
            'specials' => $specials,
        ];
    }

    public static function name(string $model, string $action): string
    {
        return $model.'.'.$action;
    }

    /**
     * @return list<string>
     */
    public static function allLeafNames(): array
    {
        $names = [];
        foreach (self::models() as $model => $meta) {
            if ($meta['crud']) {
                foreach (self::CRUD as $action) {
                    $names[] = self::name($model, $action);
                }
            }
            if ($meta['soft_delete']) {
                foreach (self::SOFT_DELETE as $action) {
                    $names[] = self::name($model, $action);
                }
            }
            foreach (array_keys($meta['specials']) as $action) {
                $names[] = self::name($model, $action);
            }
        }

        return array_values(array_unique($names));
    }

    /**
     * Seedable rows: parents first, then children with parent model key.
     *
     * @return list<array{name: string, name_dr: string, name_pa: ?string, parent: ?string}>
     */
    public static function seedRows(): array
    {
        $rows = [];
        $actionLabels = [
            'Show' => ['نمایش', null],
            'Create' => ['ایجاد', null],
            'Edit' => ['ویرایش', null],
            'Delete' => ['حذف', null],
            'Restore' => ['بازگردانی', null],
            'Force-delete' => ['حذف دائمی', null],
        ];

        foreach (self::models() as $model => $meta) {
            $rows[] = [
                'name' => $model,
                'name_dr' => $meta['label_dr'],
                'name_pa' => $meta['label_pa'],
                'parent' => null,
            ];

            if ($meta['crud']) {
                foreach (self::CRUD as $action) {
                    [$dr, $pa] = $actionLabels[$action];
                    $rows[] = [
                        'name' => self::name($model, $action),
                        'name_dr' => $dr.' '.$meta['label_dr'],
                        'name_pa' => $pa,
                        'parent' => $model,
                    ];
                }
            }

            if ($meta['soft_delete']) {
                foreach (self::SOFT_DELETE as $action) {
                    [$dr, $pa] = $actionLabels[$action];
                    $rows[] = [
                        'name' => self::name($model, $action),
                        'name_dr' => $dr.' '.$meta['label_dr'],
                        'name_pa' => $pa,
                        'parent' => $model,
                    ];
                }
            }

            foreach ($meta['specials'] as $action => [$dr, $pa]) {
                $rows[] = [
                    'name' => self::name($model, $action),
                    'name_dr' => $dr,
                    'name_pa' => $pa,
                    'parent' => $model,
                ];
            }
        }

        return $rows;
    }
}
