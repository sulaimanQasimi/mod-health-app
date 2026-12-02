<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

/**
 * One report section as a sheet: optional title, section heading, a two row
 * header (column groups + columns), the data rows and a totals row.
 */
class GeneralReportSheet implements FromArray, ShouldAutoSize, WithEvents, WithTitle
{
    /** @var list<list<string|int|null>> */
    private array $rows = [];

    /** First of the two header rows (1-based), 0 when there is no table. */
    private int $headerRow = 0;

    /** Column index (1-based) of the "total" column. */
    private int $totalColumn = 0;

    /** @var list<array{int, int}> Horizontal merges of the group header row. */
    private array $groupSpans = [];

    /**
     * @param  array{groups: list<array>, rows: list<array>, column_totals: array<string, int>, grand_total: int}  $table
     */
    public function __construct(
        private readonly string $sheetTitle,
        private readonly string $reportTitle,
        private readonly string $heading,
        private readonly string $rowLabel,
        private readonly array $table,
        private readonly string $totalLabel,
        private readonly string $unknownLabel,
        private readonly string $noDataLabel,
    ) {
        $this->build();
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    /**
     * @return list<list<string|int|null>>
     */
    public function array(): array
    {
        return $this->rows;
    }

    /**
     * @return array<class-string, callable>
     */
    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setRightToLeft(true);
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);

                if ($this->headerRow === 0) {
                    return;
                }

                $first = $this->headerRow;
                $second = $this->headerRow + 1;
                $last = count($this->rows);
                $lastLetter = Coordinate::stringFromColumnIndex($this->totalColumn);

                // Row label, "#" and total span both header rows.
                foreach (['A', 'B', $lastLetter] as $letter) {
                    $sheet->mergeCells("{$letter}{$first}:{$letter}{$second}");
                }

                foreach ($this->groupSpans as [$start, $end]) {
                    $sheet->mergeCells(
                        Coordinate::stringFromColumnIndex($start).$first.':'.Coordinate::stringFromColumnIndex($end).$first
                    );
                }

                $sheet->getStyle("A{$first}:{$lastLetter}{$last}")->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'borders' => [
                        'allBorders' => ['borderStyle' => Border::BORDER_THIN],
                    ],
                ]);

                $sheet->getStyle("A{$first}:{$lastLetter}{$second}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'E7E7FF'],
                    ],
                ]);

                $sheet->getStyle("A{$last}:{$lastLetter}{$last}")->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'F2F2F2'],
                    ],
                ]);
            },
        ];
    }

    private function build(): void
    {
        if ($this->reportTitle !== '') {
            $this->rows[] = [$this->reportTitle];
        }

        $this->rows[] = [$this->heading];

        if ($this->table['rows'] === []) {
            $this->rows[] = [$this->noDataLabel];

            return;
        }

        $this->rows[] = [];

        $this->headerRow = count($this->rows) + 1;

        $groupRow = ['#', $this->rowLabel];
        $columnRow = ['', ''];
        $columnIds = [];
        $next = 3;

        foreach ($this->table['groups'] as $group) {
            $count = count($group['columns']);

            $groupRow[] = $group['title'];
            for ($i = 1; $i < $count; $i++) {
                $groupRow[] = '';
            }

            if ($count > 1) {
                $this->groupSpans[] = [$next, $next + $count - 1];
            }

            foreach ($group['columns'] as $column) {
                $columnIds[] = $column['id'];
                $columnRow[] = $column['name'];
            }

            $next += $count;
        }

        $this->totalColumn = $next;

        $groupRow[] = $this->totalLabel;
        $columnRow[] = '';

        $this->rows[] = $groupRow;
        $this->rows[] = $columnRow;

        foreach ($this->table['rows'] as $index => $row) {
            $line = [$index + 1, $row['name'] ?? $this->unknownLabel];

            foreach ($columnIds as $id) {
                $line[] = $row['cells'][$id] ?? 0;
            }

            $line[] = $row['total'];
            $this->rows[] = $line;
        }

        $totals = ['', $this->totalLabel];
        foreach ($columnIds as $id) {
            $totals[] = $this->table['column_totals'][$id] ?? 0;
        }
        $totals[] = $this->table['grand_total'];
        $this->rows[] = $totals;
    }
}
