<?php

namespace App\Http\Requests\Reports;

use App\Services\Reports\General\GeneralReportFilters;
use Carbon\Carbon;
use Hekmatinasser\Verta\Verta;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Throwable;

class GeneralReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Access is controlled by the route's permission middleware.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $jalaliDate = function (string $attribute, mixed $value, \Closure $fail): void {
            if (self::parseJalali((string) $value) === null) {
                $fail(localize('global.general_report_invalid_date'));
            }
        };

        return [
            'search' => ['nullable', 'boolean'],
            'refresh' => ['nullable', 'boolean'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'date_from' => ['nullable', 'string', 'max:30', $jalaliDate],
            'date_to' => ['nullable', 'string', 'max:30', $jalaliDate],
            'widgets' => [Rule::requiredIf(fn () => $this->boolean('search')), 'array', 'min:1'],
            'widgets.*' => ['string', Rule::in(array_keys(config('general_report.widgets', [])))],
            'title' => ['nullable', 'string', 'max:200'],
            'show_header' => ['nullable', 'boolean'],
            'header' => ['nullable', 'array'],
            'header.*' => ['nullable', 'string', 'max:150'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'widgets.required' => localize('global.general_report_select_at_least_one_widget'),
            'widgets.min' => localize('global.general_report_select_at_least_one_widget'),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $from = $this->dateFrom();
            $to = $this->dateTo();

            if ($from && $to && $from->gt($to)) {
                $validator->errors()->add('date_to', localize('global.general_report_date_range_invalid'));
            }
        });
    }

    public function isSearch(): bool
    {
        return $this->boolean('search');
    }

    public function shouldRefresh(): bool
    {
        return $this->boolean('refresh');
    }

    /**
     * Widgets to render. Everything is selected until the user searches.
     *
     * @return list<string>
     */
    public function selectedWidgets(): array
    {
        $all = array_keys(config('general_report.widgets', []));

        if (! $this->isSearch()) {
            return $all;
        }

        return array_values(array_intersect($all, (array) $this->input('widgets', [])));
    }

    /**
     * A user bound to a branch can never report on another branch.
     */
    public function branchId(): ?int
    {
        $userBranch = $this->user()?->branch_id;

        if ($userBranch) {
            return (int) $userBranch;
        }

        return $this->filled('branch_id') ? $this->integer('branch_id') : null;
    }

    public function filters(): GeneralReportFilters
    {
        return new GeneralReportFilters(
            branchId: $this->branchId(),
            dateFrom: $this->dateFrom(),
            dateTo: $this->dateTo(),
            departmentId: $this->filled('department_id') ? $this->integer('department_id') : null,
        );
    }

    /**
     * Header lines: configured defaults overridden by what the user typed.
     *
     * @return array<string, string>
     */
    public function headerLines(): array
    {
        $defaults = config('general_report.header.lines', []);
        $custom = (array) $this->input('header', []);

        return collect($defaults)
            ->map(fn ($default, $key) => array_key_exists($key, $custom) ? (string) ($custom[$key] ?? '') : (string) $default)
            ->all();
    }

    public function showHeader(): bool
    {
        // The form always posts show_header (hidden 0 + checkbox 1), so a
        // missing value only happens on the very first visit: show the header.
        return $this->has('show_header') ? $this->boolean('show_header') : true;
    }

    private function dateFrom(): ?Carbon
    {
        return $this->filled('date_from')
            ? self::parseJalali((string) $this->input('date_from'))?->startOfDay()
            : null;
    }

    private function dateTo(): ?Carbon
    {
        return $this->filled('date_to')
            ? self::parseJalali((string) $this->input('date_to'))?->endOfDay()
            : null;
    }

    /**
     * Convert a Jalali date string (Latin or Persian digits) to a Carbon instance.
     */
    private static function parseJalali(string $value): ?Carbon
    {
        try {
            return Carbon::instance(Verta::parse(trim($value))->datetime());
        } catch (Throwable) {
            return null;
        }
    }
}
