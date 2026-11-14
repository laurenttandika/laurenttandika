<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __invoke(Request $request): View
    {
        /** @var Member $member */
        $member = $request->user('member');

        $participations = $member->participations()
            ->withPaidAmount()
            ->with(['event', 'documents'])
            ->latest('registered_at')
            ->get();

        return view('member.dashboard', [
            'member' => $member,
            'participations' => $participations,
            'openEvents' => Event::query()
                ->published()
                ->openForRegistration()
                ->whereNotIn('id', $participations->pluck('event_id'))
                ->latest('id')
                ->get(),
        ]);
    }
}
