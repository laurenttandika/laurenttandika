<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\IdentityDocument;
use App\Models\Participant;
use App\Services\ContributionStatistics;
use App\Services\Settings;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ContributionStatistics $statistics, Settings $settings): View
    {
        return view('admin.dashboard', [
            'totals' => $statistics->totals(),
            'documentCount' => IdentityDocument::query()->count(),
            'registrationOpen' => $settings->registrationOpen(),
            'hasParticipantPassword' => $settings->hasParticipantPassword(),
            'recentParticipants' => Participant::query()
                ->withContributionTotals()
                ->latest('registered_at')
                ->limit(5)
                ->get(),
            'recentActivity' => ActivityLog::query()->with('admin')->latest('id')->limit(8)->get(),
        ]);
    }
}
