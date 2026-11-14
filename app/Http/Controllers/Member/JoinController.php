<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\JoinEventRequest;
use App\Http\Requests\Member\RegisterForEventRequest;
use App\Models\Event;
use App\Models\Member;
use App\Models\Participant;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * The event registration link (/jisajili/{event}) behind every "Jiunge"
 * button: Jiunge → fill in → upload documents → submit → wait for approval.
 */
class JoinController extends Controller
{
    public const APPLICATION_RECEIVED = 'Maombi yako ya kujiunga yamepokelewa. Tafadhali subiri idhini ya msimamizi.';

    public function show(Request $request, Event $event): View|RedirectResponse
    {
        abort_unless($event->is_published && $event->self_registration, 404);

        /** @var Member|null $member */
        $member = $request->user('member');

        if ($member !== null && $this->participation($member, $event) !== null) {
            return redirect()->route('member.events.show', $event);
        }

        if (! $event->isRegistrationOpen()) {
            return view('member.closed', ['event' => $event]);
        }

        return view('member.join', ['event' => $event, 'member' => $member]);
    }

    /**
     * A new person: create their account and their pending application.
     * People whose phone number already has an account are sent to log in
     * by the form request; their password is never changed here.
     */
    public function store(RegisterForEventRequest $request, Event $event, RegistrationService $registrations): RedirectResponse
    {
        abort_unless($event->is_published && $event->acceptsSelfRegistration(), 404);

        $participant = $registrations->registerNewApplicant($event, [
            'full_name' => $request->validated('full_name'),
            'phone_number' => $request->normalizedPhoneNumber(),
            'password' => $request->validated('password'),
            'expected_amount' => $request->validated('expected_amount'),
            'public_display_consent' => $request->boolean('public_display_consent'),
        ], $request->uploadedDocuments());

        Auth::guard('member')->login($participant->member);
        $request->session()->regenerate();

        return redirect()->route('member.events.show', $event)->with('success', self::APPLICATION_RECEIVED);
    }

    /**
     * A logged-in member applying to join another event.
     */
    public function storeForMember(JoinEventRequest $request, Event $event, RegistrationService $registrations): RedirectResponse
    {
        abort_unless($event->is_published && $event->acceptsSelfRegistration(), 404);

        /** @var Member $member */
        $member = $request->user('member');

        if ($this->participation($member, $event) === null) {
            $registrations->register($event, [
                'member' => $member,
                'expected_amount' => $request->validated('expected_amount'),
                'public_display_consent' => $request->boolean('public_display_consent'),
            ], $request->uploadedDocuments());

            session()->flash('success', self::APPLICATION_RECEIVED);
        }

        return redirect()->route('member.events.show', $event);
    }

    private function participation(Member $member, Event $event): ?Participant
    {
        return $event->participants()->where('member_id', $member->id)->first();
    }
}
