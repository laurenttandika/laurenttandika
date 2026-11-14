<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\ContributionStatistics;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(ContributionStatistics $statistics): View
    {
        $events = Event::query()
            ->published()
            ->orderByDesc('registration_open')
            ->orderByDesc('event_date')
            ->latest('id')
            ->get();

        return view('home', [
            'events' => $events,
            'totals' => $events->mapWithKeys(fn (Event $event) => [$event->id => $statistics->totals($event)]),
        ]);
    }
}
