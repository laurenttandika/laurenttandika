<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ContributionReport;
use App\Exports\ParticipantsExport;
use App\Exports\PaymentsExport;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\ActivityLogger;
use App\Services\ContributionStatistics;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Administrator-only reports per event. Identification documents are never included.
 */
class ExportController extends Controller
{
    private const NO_CACHE = ['Cache-Control' => 'no-store, private', 'Pragma' => 'no-cache'];

    public function __construct(private ContributionReport $report, private ActivityLogger $activity) {}

    public function excel(Event $event, ContributionStatistics $statistics): BinaryFileResponse
    {
        Gate::authorize('export', $event);

        $this->activity->log('export.excel', $event);

        return Excel::download(
            new ParticipantsExport($event, $this->report->rows($event), $statistics->totals($event), $this->report->expenses($event)),
            $this->filename($event, 'xlsx'),
            ExcelWriter::XLSX,
            self::NO_CACHE,
        );
    }

    public function csv(Event $event): BinaryFileResponse
    {
        Gate::authorize('export', $event);

        $this->activity->log('export.csv', $event);

        return Excel::download(
            ParticipantsExport::csv($event, $this->report->rows($event)),
            $this->filename($event, 'csv'),
            ExcelWriter::CSV,
            ['Content-Type' => 'text/csv; charset=UTF-8', ...self::NO_CACHE],
        );
    }

    public function pdf(Event $event, ContributionStatistics $statistics): Response
    {
        Gate::authorize('export', $event);

        $this->activity->log('export.pdf', $event);

        return Pdf::loadView('admin.reports.pdf', [
            'event' => $event,
            'rows' => $this->report->rows($event),
            'expenses' => $this->report->expenses($event),
            'totals' => $statistics->totals($event),
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption(['isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false])
            ->download($this->filename($event, 'pdf'))
            ->withHeaders(self::NO_CACHE);
    }

    public function payments(Event $event): BinaryFileResponse
    {
        Gate::authorize('export', $event);

        $this->activity->log('export.payments', $event);

        return Excel::download(
            new PaymentsExport($event),
            'uwaka-'.$event->slug.'-malipo-'.now()->format('Y-m-d-His').'.xlsx',
            ExcelWriter::XLSX,
            self::NO_CACHE,
        );
    }

    private function filename(Event $event, string $extension): string
    {
        return 'uwaka-'.$event->slug.'-michango-'.now()->format('Y-m-d-His').'.'.$extension;
    }
}
