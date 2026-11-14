<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\ContributionStatistics;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicEventController extends Controller
{
    public function show(Request $request, Event $event, ContributionStatistics $statistics): View
    {
        abort_unless($event->is_published, 404);

        $search = mb_substr(trim($request->string('q')->toString()), 0, 100);

        $participants = $event->public_list
            ? $event->approvedParticipants()
                ->publiclyListed()
                ->select(['participants.id', 'participants.member_id', 'participants.expected_amount'])
                ->withPaidAmount()
                ->with('member:id,full_name')
                ->search($search)
                ->orderByMemberName()
                ->paginate(50)
                ->withQueryString()
            : null;

        $allCount = $event->approvedParticipants()->count();
        $hiddenCount = $allCount - $event->approvedParticipants()->publiclyListed()->count();
        $includesHidden = $hiddenCount === 0 || $hiddenCount >= config('uwaka.public_stats_min_hidden');

        return view('events.show', [
            'event' => $event,
            'participants' => $participants,
            'search' => $search,
            'totals' => $statistics->totals($event, $includesHidden ? null : $event->approvedParticipants()->publiclyListed()->getQuery()),
            'statisticsScope' => $includesHidden ? 'all' : 'public',
            'hiddenCount' => $hiddenCount,
            'expenses' => $event->show_expenses
                ? $event->expenses()->valid()->latest('spent_on')->latest('id')->get(['id', 'amount', 'spent_on', 'description'])
                : collect(),
        ]);
    }
}
