<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StyledReportExport extends DefaultValueBinder implements
    FromArray,
    WithTitle,
    ShouldAutoSize,
    WithEvents,
    WithCustomValueBinder,
    WithStrictNullComparison
{
    private const CURRENCY_FORMAT = '"Rp "#,##0;-"Rp "#,##0;"Rp "0';
    private const INTEGER_FORMAT = '#,##0';
    private const DECIMAL_FORMAT = '0.0';

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, int>  $headerRows
     * @param  array<int, int>  $totalRows
     * @param  array<int, array{startRow: int, endRow: int, colCount: int}>  $tables
     * @param  array<string, array{0: int, 1: int}>  $currencyRanges
     * @param  array<string, array{0: int, 1: int}>  $integerRanges
     * @param  array<string, array{0: int, 1: int}>  $decimalRanges
     * @param  array<string, array{0: int, 1: int}>  $centerRanges
     * @param  array<int, string>  $stringColumns
     * @param  array<int, string>  $wrapColumns
     * @param  array<int, string>  $mergeRanges
     */
    public function __construct(
        private string $sheetTitle,
        private array $rows,
        private array $headerRows = [],
        private array $totalRows = [],
        private array $tables = [],
        private array $currencyRanges = [],
        private array $integerRanges = [],
        private array $decimalRanges = [],
        private array $centerRanges = [],
        private array $stringColumns = [],
        private int $dataStartRow = 6,
        private ?string $autoFilterRange = null,
        private ?string $freezePaneCell = null,
        private array $wrapColumns = [],
        private array $mergeRanges = []
    ) {}

    public function array(): array
    {
        return array_map(
            static fn (array $row): array => empty($row) ? [null] : $row,
            $this->rows
        );
    }

    public function title(): string
    {
        $clean = str_replace(['\\', '/', '?', '*', ':', '[', ']'], '-', $this->sheetTitle);
        return mb_substr(trim($clean) ?: 'Report', 0, 31);
    }

    public function bindValue(Cell $cell, $value): bool
    {
        if (
            in_array($cell->getColumn(), $this->stringColumns, true)
            && $cell->getRow() >= $this->dataStartRow
            && $value !== null
        ) {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);
            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                foreach ($this->mergeRanges as $range) {
                    $sheet->mergeCells($range);
                }
                $this->applyBaseTitleAndMeta($sheet);
                $this->applyTableStyles($sheet);
                $this->applyNumberAndAlignmentFormats($sheet);
                $this->applySheetLayout($sheet);
            },
        ];
    }

    private function applyBaseTitleAndMeta(Worksheet $sheet): void
    {
        $sheet->getStyle('A1')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '1E3A8A'],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        foreach ([2, 3] as $metaRow) {
            $sheet->getStyle("A{$metaRow}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 10,
                    'color' => ['rgb' => '475569'],
                ],
            ]);
            $sheet->getStyle("B{$metaRow}")->applyFromArray([
                'font' => [
                    'size' => 10,
                    'color' => ['rgb' => '0F172A'],
                ],
            ]);
        }
    }

    private function applyTableStyles(Worksheet $sheet): void
    {
        foreach ($this->tables as $tbl) {
            $lastCol = Coordinate::stringFromColumnIndex($tbl['colCount']);
            $startRow = $tbl['startRow'];
            $endRow = $tbl['endRow'];
            if ($endRow < $startRow) {
                continue;
            }

            $sheet->getStyle("A{$startRow}:{$lastCol}{$endRow}")->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
        }

        foreach ($this->headerRows as $headerRow) {
            $colCount = $this->resolveRowColCount($headerRow);
            $lastCol = Coordinate::stringFromColumnIndex($colCount);
            $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 10,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '2563EB'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
            $sheet->getRowDimension($headerRow)->setRowHeight(24);
        }

        foreach ($this->totalRows as $totalRow) {
            $colCount = $this->resolveRowColCount($totalRow);
            $lastCol = Coordinate::stringFromColumnIndex($colCount);
            $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 10,
                    'color' => ['rgb' => '0F172A'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => 'EFF6FF'],
                ],
                'borders' => [
                    'top' => [
                        'borderStyle' => Border::BORDER_MEDIUM,
                        'color' => ['rgb' => '93C5FD'],
                    ],
                    'bottom' => [
                        'borderStyle' => Border::BORDER_DOUBLE,
                        'color' => ['rgb' => '2563EB'],
                    ],
                ],
            ]);
            $sheet->getRowDimension($totalRow)->setRowHeight(22);
        }
    }

    private function applyNumberAndAlignmentFormats(Worksheet $sheet): void
    {
        $this->applyColumnFormatRanges($sheet, $this->currencyRanges, self::CURRENCY_FORMAT, Alignment::HORIZONTAL_RIGHT);
        $this->applyColumnFormatRanges($sheet, $this->integerRanges, self::INTEGER_FORMAT, Alignment::HORIZONTAL_RIGHT);
        $this->applyColumnFormatRanges($sheet, $this->decimalRanges, self::DECIMAL_FORMAT, Alignment::HORIZONTAL_RIGHT);

        foreach ($this->centerRanges as $col => $bounds) {
            if ($bounds[1] >= $bounds[0]) {
                $sheet->getStyle("{$col}{$bounds[0]}:{$col}{$bounds[1]}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }
    }

    /**
     * @param  array<string, array{0: int, 1: int}>  $ranges
     */
    private function applyColumnFormatRanges(Worksheet $sheet, array $ranges, string $formatCode, string $align): void
    {
        foreach ($ranges as $col => $bounds) {
            if ($bounds[1] < $bounds[0]) {
                continue;
            }
            $range = "{$col}{$bounds[0]}:{$col}{$bounds[1]}";
            $sheet->getStyle($range)->getNumberFormat()->setFormatCode($formatCode);
            $sheet->getStyle($range)->getAlignment()->setHorizontal($align);
        }
    }

    private function applySheetLayout(Worksheet $sheet): void
    {
        if ($this->autoFilterRange !== null && $this->autoFilterRange !== '') {
            $sheet->setAutoFilter($this->autoFilterRange);
        }

        if ($this->freezePaneCell !== null && $this->freezePaneCell !== '') {
            $sheet->freezePane($this->freezePaneCell);
        }

        $highestRow = $sheet->getHighestRow();
        foreach ($this->wrapColumns as $wrapCol) {
            $dim = $sheet->getColumnDimension($wrapCol);
            $dim->setAutoSize(false);
            $dim->setWidth(42);
            if ($highestRow >= $this->dataStartRow) {
                $sheet->getStyle("{$wrapCol}{$this->dataStartRow}:{$wrapCol}{$highestRow}")
                    ->getAlignment()
                    ->setWrapText(true);
            }
        }
    }

    private function resolveRowColCount(int $oneBasedRow): int
    {
        foreach ($this->tables as $tbl) {
            if ($oneBasedRow >= $tbl['startRow'] && $oneBasedRow <= $tbl['endRow']) {
                return max(1, $tbl['colCount']);
            }
        }

        $idx = $oneBasedRow - 1;
        return max(1, count($this->rows[$idx] ?? []));
    }
}
