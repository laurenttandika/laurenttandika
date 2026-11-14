<?php

namespace App\Exports;

use App\Models\Expense;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExpensesSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles, WithTitle
{
    use TextSafeValueBinder;

    /**
     * @param  Collection<int, Expense>  $expenses
     */
    public function __construct(private Collection $expenses) {}

    /**
     * @return list<list<int|string|null>>
     */
    public function array(): array
    {
        return $this->expenses->map(fn (Expense $expense) => [
            $expense->spent_on->format('d/m/Y'),
            $expense->description,
            $expense->amount,
            $expense->reference,
            $expense->notes,
            $expense->recorder->name,
        ])->values()->all();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return ['Tarehe', 'Maelezo', 'Kiasi (TZS)', 'Kumbukumbu', 'Maelezo ya Ziada', 'Imerekodiwa na'];
    }

    public function title(): string
    {
        return 'Matumizi';
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        return ['C' => '#,##0'];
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
