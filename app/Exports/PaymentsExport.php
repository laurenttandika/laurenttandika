<?php

namespace App\Exports;

use App\Models\Event;
use App\Models\Payment;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PaymentsExport implements FromArray, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles, WithTitle
{
    use TextSafeValueBinder;

    public function __construct(private Event $event) {}

    /**
     * @return list<list<int|string|null>>
     */
    public function array(): array
    {
        return Payment::query()
            ->whereHas('participant', fn ($query) => $query->where('event_id', $this->event->id))
            ->with(['participant:id,member_id,registration_reference', 'participant.member:id,full_name', 'recorder:id,name', 'reverser:id,name'])
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get()
            ->map(fn (Payment $payment) => [
                $payment->payment_date->format('d/m/Y'),
                $payment->participant->registration_reference,
                $payment->participant->member->full_name,
                $payment->amount,
                $payment->payment_method->label(),
                $payment->payment_reference,
                $payment->notes,
                $payment->recorder->name,
                $payment->created_at->format('d/m/Y H:i'),
                $payment->isReversed() ? 'Imebatilishwa' : 'Halali',
                $payment->reversed_at?->format('d/m/Y H:i'),
                $payment->reverser?->name,
                $payment->reversal_reason,
            ])
            ->all();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Tarehe ya Malipo', 'Namba ya Usajili', 'Jina la Mshiriki', 'Kiasi (TZS)', 'Njia ya Malipo',
            'Kumbukumbu ya Malipo', 'Maelezo', 'Imerekodiwa na', 'Muda wa Kurekodi', 'Hali',
            'Muda wa Kubatilisha', 'Imebatilishwa na', 'Sababu ya Kubatilisha',
        ];
    }

    public function title(): string
    {
        return 'Historia ya Malipo';
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return ['D' => '#,##0'];
    }

    /**
     * @return array<int|string, mixed>
     */
    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '722F37']]],
        ];
    }
}
