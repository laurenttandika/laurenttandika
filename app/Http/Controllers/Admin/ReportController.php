<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Payment;
use App\Services\ContributionStatistics;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(Event $event, ContributionStatistics $statistics): View
    {
        Gate::authorize('export', $event);

        return view('admin.reports.index', [
            'event' => $event,
            'totals' => $statistics->totals($event),
            'methodTotals' => Payment::query()
                ->valid()
                ->whereHas('participant', fn ($query) => $query->where('event_id', $event->id))
                ->selectRaw('payment_method, count(*) as payments_count, sum(amount) as total_amount')
                ->groupBy('payment_method')
                ->orderByDesc('total_amount')
                ->toBase()
                ->get(),
        ]);
    }
}
