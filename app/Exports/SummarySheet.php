<?php

namespace App\Exports;

use App\Models\Event;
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
    public function __construct(private Event $event, private ContributionTotals $totals) {}

    /**
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        $rows = [
            ['UWAKA — '.mb_strtoupper($this->event->name), ''],
            ['Aina ya mchango', $this->event->contribution_mode->label()],
            ['Tarehe ya ripoti', now()->format('d/m/Y H:i')],
            ['Mwisho wa michango', $this->event->contribution_deadline?->format('d/m/Y') ?? '—'],
            ['', ''],
            ['Washiriki', $this->totals->participants],
        ];

        if ($this->event->contribution_mode->hasObligation()) {
            $rows[] = [$this->event->contribution_mode->expectedLabel().' (TZS)', $this->totals->expectedTotal];
        }

        $rows[] = ['Imepokelewa (TZS)', $this->totals->receivedTotal];

        if ($this->event->contribution_mode->hasObligation()) {
            $rows[] = ['Salio (TZS)', $this->totals->outstandingTotal];
            $rows[] = ['Wamekamilisha', $this->totals->completedCount];
            $rows[] = ['Sehemu', $this->totals->partialCount];
            $rows[] = ['Bado', $this->totals->unpaidCount];
            $rows[] = ['Wamechelewa', $this->totals->overdueCount];
        }

        $rows[] = ['Matumizi (TZS)', $this->totals->expensesTotal];
        $rows[] = ['Iliyobaki (TZS)', $this->totals->remaining()];

        return $rows;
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
            'A6:A20' => ['font' => ['bold' => true]],
        ];
    }
}
