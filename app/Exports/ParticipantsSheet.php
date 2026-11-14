<?php

namespace App\Exports;

use App\Support\SpreadsheetSafe;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ParticipantsSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithCustomCsvSettings, WithCustomValueBinder, WithHeadings, WithStrictNullComparison, WithStyles, WithTitle
{
    use TextSafeValueBinder;

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     */
    public function __construct(private Collection $rows, private bool $forCsv = false) {}

    /**
     * @return list<list<int|string>>
     */
    public function array(): array
    {
        return $this->rows->map(fn (array $row) => [
            $row['reference'],
            $this->text($row['name']),
            $this->text($row['phone']),
            $row['registered_at'],
            $row['required'],
            $row['paid'],
            $row['balance'],
            $row['credit'],
            $row['status'],
        ])->values()->all();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        return [
            'Namba ya Usajili',
            'Jina Kamili',
            'Namba ya Simu',
            'Tarehe ya Usajili',
            'Kiasi Kinachotakiwa (TZS)',
            'Jumla Iliyolipwa (TZS)',
            'Salio (TZS)',
            'Ziada (TZS)',
            'Hali ya Mchango',
        ];
    }

    public function title(): string
    {
        return 'Washiriki';
    }

    /**
     * @return array<string, string>
     */
    public function columnFormats(): array
    {
        if ($this->forCsv) {
            return [];
        }

        return [
            'E' => '#,##0',
            'F' => '#,##0',
            'G' => '#,##0',
            'H' => '#,##0',
        ];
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

    /**
     * @return array<string, mixed>
     */
    public function getCsvSettings(): array
    {
        return [
            'use_bom' => true,
            'output_encoding' => 'UTF-8',
        ];
    }

    private function text(string $value): string
    {
        return $this->forCsv ? SpreadsheetSafe::text($value) : $value;
    }
}
