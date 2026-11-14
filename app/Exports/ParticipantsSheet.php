<?php

namespace App\Exports;

use App\Models\Event;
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
    public function __construct(private Event $event, private Collection $rows, private bool $forCsv = false) {}

    private function hasObligation(): bool
    {
        return $this->event->contribution_mode->hasObligation();
    }

    /**
     * @return list<list<int|string|null>>
     */
    public function array(): array
    {
        return $this->rows->map(function (array $row) {
            $base = [$row['reference'], $this->text($row['name']), $this->text($row['phone']), $row['registered_at']];

            return $this->hasObligation()
                ? [...$base, $row['expected'], $row['paid'], $row['balance'], $row['credit'], $row['status']]
                : [...$base, $row['paid']];
        })->values()->all();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        $base = ['Namba ya Usajili', 'Jina', 'Simu', 'Tarehe'];

        return $this->hasObligation()
            ? [...$base, $this->event->contribution_mode->expectedLabel().' (TZS)', 'Kilicholipwa (TZS)', 'Salio (TZS)', 'Ziada (TZS)', 'Hali']
            : [...$base, 'Mchango (TZS)'];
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

        return $this->hasObligation()
            ? ['E' => '#,##0', 'F' => '#,##0', 'G' => '#,##0', 'H' => '#,##0']
            : ['E' => '#,##0'];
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
        return ['use_bom' => true, 'output_encoding' => 'UTF-8'];
    }

    private function text(string $value): string
    {
        return $this->forCsv ? SpreadsheetSafe::text($value) : $value;
    }
}
