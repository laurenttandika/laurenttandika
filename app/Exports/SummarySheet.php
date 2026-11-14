<?php

namespace App\Exports;

use App\Support\ContributionTotals;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SummarySheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithStrictNullComparison, WithStyles, WithTitle
{
    public function __construct(private ContributionTotals $totals) {}

    /**
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        return [
            ['UWAKA SAFARI MOROGORO — TAARIFA YA MICHANGO', ''],
            ['Tarehe ya Ripoti', now()->format('d/m/Y H:i')],
            ['', ''],
            ['Jumla ya Washiriki', $this->totals->participants],
            ['Jumla ya Michango Inayotakiwa (TZS)', $this->totals->requiredTotal],
            ['Jumla ya Michango Iliyopokelewa (TZS)', $this->totals->receivedTotal],
            ['Jumla ya Salio (TZS)', $this->totals->outstandingTotal],
            ['Jumla ya Ziada (TZS)', $this->totals->creditTotal],
            ['Waliochangia Kikamilifu', $this->totals->completedCount],
            ['Waliochangia Sehemu', $this->totals->partialCount],
            ['Bado Hawajachangia', $this->totals->unpaidCount],
        ];
    }

    public function title(): string
    {
        return 'Muhtasari';
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return ['B' => '#,##0'];
    }

    /**
     * @return array<int|string, mixed>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '722F37']]],
            'A4:A11' => ['font' => ['bold' => true]],
        ];
    }
}
