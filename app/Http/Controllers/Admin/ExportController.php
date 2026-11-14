<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ContributionReport;
use App\Exports\ParticipantsExport;
use App\Exports\PaymentsExport;
use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Services\ActivityLogger;
use App\Services\ContributionStatistics;
use App\Services\Settings;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Administrator-only reports. Identification documents are never included.
 */
class ExportController extends Controller
{
    private const NO_CACHE = ['Cache-Control' => 'no-store, private', 'Pragma' => 'no-cache'];

    public function __construct(private ContributionReport $report, private ActivityLogger $activity) {}

    public function excel(ContributionStatistics $statistics): BinaryFileResponse
    {
        Gate::authorize('export', Participant::class);

        $this->activity->log('export.excel');

        return Excel::download(
            new ParticipantsExport($this->report->rows(), $statistics->totals()),
            $this->filename('xlsx'),
            ExcelWriter::XLSX,
            self::NO_CACHE,
        );
    }

    public function csv(): BinaryFileResponse
    {
        Gate::authorize('export', Participant::class);

        $this->activity->log('export.csv');

        return Excel::download(
            ParticipantsExport::csv($this->report->rows()),
            $this->filename('csv'),
            ExcelWriter::CSV,
            ['Content-Type' => 'text/csv; charset=UTF-8', ...self::NO_CACHE],
        );
    }

    public function pdf(ContributionStatistics $statistics, Settings $settings): Response
    {
        Gate::authorize('export', Participant::class);

        $this->activity->log('export.pdf');

        return Pdf::loadView('admin.reports.pdf', [
            'rows' => $this->report->rows(),
            'totals' => $statistics->totals(),
            'appName' => $settings->appName(),
            'generatedAt' => now(),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption(['isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false])
            ->download($this->filename('pdf'))
            ->withHeaders(self::NO_CACHE);
    }

    public function payments(): BinaryFileResponse
    {
        Gate::authorize('export', Participant::class);

        $this->activity->log('export.payments');

        return Excel::download(
            new PaymentsExport,
            'uwaka-historia-ya-malipo-'.now()->format('Y-m-d-His').'.xlsx',
            ExcelWriter::XLSX,
            self::NO_CACHE,
        );
    }

    private function filename(string $extension): string
    {
        return 'uwaka-taarifa-ya-michango-'.now()->format('Y-m-d-His').'.'.$extension;
    }
}
