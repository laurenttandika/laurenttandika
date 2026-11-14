<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Member;
use App\Services\ContributionStatistics;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ContributionStatistics $statistics): View
    {
        Gate::authorize('viewAny', Event::class);

        $events = Event::query()->orderByDesc('is_published')->latest('id')->get();

        return view('admin.dashboard', [
            'events' => $events,
            'totals' => $events->mapWithKeys(fn (Event $event) => [$event->id => $statistics->totals($event)]),
            'memberCount' => Member::query()->count(),
        ]);
    }
}
