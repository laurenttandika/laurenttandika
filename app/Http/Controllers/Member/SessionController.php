<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\LoginRequest;
use App\Models\Event;
use App\Models\Member;
use App\Services\ActivityLogger;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Simple login with phone number and password. Nobody is forced to change
 * their password.
 */
class SessionController extends Controller
{
    public function create(Request $request): View
    {
        return view('member.login', ['joiningEvent' => $this->joiningEvent($request->query('tukio'))]);
    }

    public function store(LoginRequest $request, ActivityLogger $activity, RegistrationService $registrations): RedirectResponse
    {
        $phone = $request->normalizedPhoneNumber();
        $joiningEvent = $this->joiningEvent($request->input('tukio'));

        if ($phone === null || ! Auth::guard('member')->attempt(['phone_number' => $phone, 'password' => $request->validated('password')], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('phone_number', 'tukio'))
                ->withErrors(['phone_number' => 'Namba ya simu au nenosiri si sahihi.']);
        }

        $request->session()->regenerate();

        /** @var Member $member */
        $member = Auth::guard('member')->user();
        $member->forceFill(['last_login_at' => now()])->save();

        $activity->log('member.login', $member, member: $member);

        if ($joiningEvent !== null) {
            return $this->continueJoining($member, $joiningEvent, $registrations);
        }

        return redirect()->intended(route('member.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('member')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * After logging in from an event's registration link: already enrolled
     * members see their status; when the event needs no documents or ahadi
     * the application is submitted straight away; otherwise the member lands
     * on the short form for the remaining details.
     */
    private function continueJoining(Member $member, Event $event, RegistrationService $registrations): RedirectResponse
    {
        if ($event->participants()->where('member_id', $member->id)->exists()) {
            return redirect()->route('member.events.show', $event);
        }

        if (! $event->acceptsSelfRegistration() || $event->needsJoinDetails()) {
            return redirect()->route('events.join', $event);
        }

        $registrations->register($event, ['member' => $member, 'public_display_consent' => false]);

        return redirect()->route('member.events.show', $event)->with('success', JoinController::APPLICATION_RECEIVED);
    }

    private function joiningEvent(mixed $slug): ?Event
    {
        if (! is_string($slug) || $slug === '') {
            return null;
        }

        return Event::query()->published()->where('self_registration', true)->where('slug', $slug)->first();
    }
}
