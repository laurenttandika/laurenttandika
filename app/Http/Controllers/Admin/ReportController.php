<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Models\Payment;
use App\Services\ContributionStatistics;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __invoke(ContributionStatistics $statistics): View
    {
        Gate::authorize('export', Participant::class);

        return view('admin.reports.index', [
            'totals' => $statistics->totals(),
            'paymentCount' => Payment::query()->valid()->count(),
            'reversedCount' => Payment::query()->whereNotNull('reversed_at')->count(),
            'methodTotals' => Payment::query()
                ->valid()
                ->selectRaw('payment_method, count(*) as payments_count, sum(amount) as total_amount')
                ->groupBy('payment_method')
                ->orderByDesc('total_amount')
                ->toBase()
                ->get(),
        ]);
    }
}
