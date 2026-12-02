<?php

namespace App\Http\Requests\Reports;

use Illuminate\Validation\Rule;

/**
 * PDF / Excel export of the general report.
 *
 * Takes the same filters as the report page, plus:
 *  - widget: export a single section instead of every selected one
 *  - trim[widget][hide|remove|min]: what the user trimmed on screen
 */
class GeneralReportExportRequest extends GeneralReportRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'widget' => ['nullable', 'string', Rule::in(array_keys(config('general_report.widgets', [])))],
            'trim' => ['nullable', 'array'],
            'trim.*.hide' => ['nullable', 'array'],
            'trim.*.hide.*' => ['nullable', 'string', 'max:191'],
            'trim.*.remove' => ['nullable', 'array'],
            'trim.*.remove.*' => ['nullable', 'string', 'max:191'],
            'trim.*.min' => ['nullable', 'integer', 'min:0'],
        ]);
    }

    /**
     * Sections to export: the requested one, or every selected section.
     *
     * @return list<string>
     */
    public function exportWidgets(): array
    {
        return $this->filled('widget')
            ? [(string) $this->input('widget')]
            : $this->selectedWidgets();
    }

    /**
     * What the user trimmed on screen for one section.
     *
     * @return array{hide: list<string>, remove: list<string>, min: int}
     */
    public function trimFor(string $widget): array
    {
        $trim = (array) (((array) $this->input('trim', []))[$widget] ?? []);

        return [
            'hide' => array_values(array_map('strval', (array) ($trim['hide'] ?? []))),
            'remove' => array_values(array_map('strval', (array) ($trim['remove'] ?? []))),
            'min' => max((int) ($trim['min'] ?? 0), 0),
        ];
    }
}
