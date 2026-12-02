<?php

namespace App\Exports;

use App\Enums\DocumentType;
use App\Models\Event;
use App\Services\IdentityDocuments;
use App\Support\SpreadsheetSafe;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomCsvSettings;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithDrawings;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ParticipantsSheet implements FromArray, ShouldAutoSize, WithColumnFormatting, WithCustomCsvSettings, WithCustomValueBinder, WithDrawings, WithHeadings, WithStrictNullComparison, WithStyles, WithTitle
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

            $values = $this->hasObligation()
                ? [...$base, $row['expected'], $row['paid'], $row['balance'], $row['credit'], $row['status']]
                : [...$base, $row['paid']];

            return $this->forCsv ? $values : [...$values, null, null];
        })->values()->all();
    }

    /**
     * @return list<string>
     */
    public function headings(): array
    {
        $base = ['Namba ya Usajili', 'Jina', 'Simu', 'Tarehe'];

        $headings = $this->hasObligation()
            ? [...$base, $this->event->contribution_mode->expectedLabel().' (TZS)', 'Kilicholipwa (TZS)', 'Salio (TZS)', 'Ziada (TZS)', 'Hali']
            : [...$base, 'Mchango (TZS)'];

        return $this->forCsv ? $headings : [...$headings, 'Kitambulisho', 'Nyaraka'];
    }

    /**
     * @return list<MemoryDrawing>
     */
    public function drawings(): array
    {
        if ($this->forCsv || $this->rows->isEmpty()) {
            return [];
        }

        $participants = $this->event->approvedParticipants()
            ->whereIn('registration_reference', $this->rows->pluck('reference'))
            ->with('documents')->get()->keyBy('registration_reference');
        $documents = app(IdentityDocuments::class);
        $drawings = [];

        foreach ($this->rows->values() as $index => $row) {
            foreach ([DocumentType::Id, DocumentType::Other] as $offset => $type) {
                $document = $participants->get($row['reference'])?->document($type);

                if ($document === null || ! $document->isImage() || ! $documents->exists($document)) {
                    continue;
                }

                $drawing = MemoryDrawing::fromString(Storage::disk($document->storage_disk)->get($document->storage_path));
                $drawing->setName($type->label());
                $drawing->setDescription($type->label().' - '.$row['reference']);
                $drawing->setCoordinates(Coordinate::stringFromColumnIndex(($this->hasObligation() ? 10 : 6) + $offset).($index + 2));
                $drawing->setWidthAndHeight(140, 100);
                $drawing->setOffsetX(5)->setOffsetY(5);
                $drawings[] = $drawing;
            }
        }

        return $drawings;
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
        if (! $this->forCsv) {
            foreach ([$this->hasObligation() ? 'J' : 'F', $this->hasObligation() ? 'K' : 'G'] as $column) {
                $sheet->getColumnDimension($column)->setAutoSize(false)->setWidth(22);
            }

            foreach ($sheet->getDrawingCollection() as $drawing) {
                [, $row] = Coordinate::coordinateFromString($drawing->getCoordinates());
                $sheet->getRowDimension($row)->setRowHeight(84);
            }
        }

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
