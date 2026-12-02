<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/**
 * General report workbook: one sheet per report section.
 *
 * @phpstan-type Section array{key: string, label: string, row_label: string, table: array}
 */
class GeneralReportExport implements WithMultipleSheets
{
    /**
     * @param  list<array{key: string, label: string, row_label: string, table: array}>  $sections
     */
    public function __construct(
        private readonly array $sections,
        private readonly string $reportTitle,
        private readonly string $totalLabel,
        private readonly string $unknownLabel,
        private readonly string $noDataLabel,
    ) {
    }

    /**
     * @return list<GeneralReportSheet>
     */
    public function sheets(): array
    {
        $usedTitles = [];
        $sheets = [];

        foreach ($this->sections as $section) {
            $sheets[] = new GeneralReportSheet(
                sheetTitle: $this->sheetTitle($section['label'], $usedTitles),
                reportTitle: $this->reportTitle,
                heading: $section['label'],
                rowLabel: $section['row_label'],
                table: $section['table'],
                totalLabel: $this->totalLabel,
                unknownLabel: $this->unknownLabel,
                noDataLabel: $this->noDataLabel,
            );
        }

        return $sheets;
    }

    /**
     * Excel sheet names are limited to 31 characters, cannot contain
     * \ / ? * [ ] : and must be unique (case insensitive).
     *
     * @param  list<string>  $used
     */
    private function sheetTitle(string $label, array &$used): string
    {
        $clean = trim((string) preg_replace('/[\\\\\/\?\*\[\]:]/u', ' ', $label));
        $title = mb_substr($clean !== '' ? $clean : 'Sheet', 0, 31);

        $suffix = 1;
        while (in_array(mb_strtolower($title), $used, true)) {
            $suffix++;
            $title = mb_substr($clean, 0, 27).' ('.$suffix.')';
        }

        $used[] = mb_strtolower($title);

        return $title;
    }
}
