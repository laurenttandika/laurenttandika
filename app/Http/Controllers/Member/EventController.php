<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\JoinEventRequest;
use App\Http\Requests\Member\UpdateParticipationRequest;
use App\Models\Event;
use App\Models\Member;
use App\Models\Participant;
use App\Services\ActivityLogger;
use App\Services\IdentityDocuments;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * A logged-in member joining an event and managing their participation.
 */
class EventController extends Controller
{
    public function create(Request $request, Event $event): View|RedirectResponse
    {
        abort_unless($event->is_published && $event->self_registration, 404);

        if ($this->participation($request, $event)) {
            return redirect()->route('member.events.show', $event);
        }

        if (! $event->isRegistrationOpen()) {
            return view('member.closed', ['event' => $event]);
        }

        return view('member.join', ['event' => $event]);
    }

    public function store(JoinEventRequest $request, Event $event, RegistrationService $registrations): RedirectResponse
    {
        abort_unless($event->is_published && $event->acceptsSelfRegistration(), 404);

        if ($this->participation($request, $event)) {
            return redirect()->route('member.events.show', $event);
        }

        $registrations->register($event, [
            'member' => $request->user('member'),
            'expected_amount' => $request->validated('expected_amount'),
            'public_display_consent' => $request->boolean('public_display_consent'),
        ], $request->validated('document'));

        return redirect()->route('member.events.show', $event)->with('success', 'Umejiunga na '.$event->name.'.');
    }

    public function show(Request $request, Event $event): View
    {
        $participant = $this->participation($request, $event);

        abort_if($participant === null, 404);

        $participant->load([
            'identityDocument',
            'payments' => fn ($query) => $query->valid()->latest('payment_date')->latest('id'),
        ]);

        return view('member.event', [
            'event' => $event,
            'participant' => $participant,
            'summary' => $participant->contributionSummary(),
        ]);
    }

    public function update(UpdateParticipationRequest $request, Event $event, IdentityDocuments $documents, ActivityLogger $activity): RedirectResponse
    {
        $participant = $this->participation($request, $event);

        abort_if($participant === null, 404);

        /** @var Member $member */
        $member = $request->user('member');

        DB::transaction(function () use ($request, $participant, $documents, $activity, $member) {
            $participant->public_display_consent = $request->boolean('public_display_consent');
            $changes = [];

            if ($participant->isDirty('public_display_consent')) {
                $participant->consent_recorded_at = now();
                $changes['public_display_consent'] = $participant->public_display_consent;
                $participant->save();
            }

            if ($request->validated('document') !== null) {
                $documents->store($participant, $request->validated('document'));
                $changes['document_replaced'] = true;
            }

            if ($changes !== []) {
                $activity->log('participant.self_updated', $participant, newValues: $changes, member: $member);
            }
        });

        return redirect()->route('member.events.show', $event)->with('success', 'Imehifadhiwa.');
    }

    private function participation(Request $request, Event $event): ?Participant
    {
        return $event->participants()->where('member_id', $request->user('member')->id)->first();
    }
}
