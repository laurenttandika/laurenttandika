<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\RegisterRequest;
use App\Models\Participant;
use App\Services\RegistrationService;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    private const SUCCESS_SESSION_KEY = 'registration.completed';

    public function create(Settings $settings): View
    {
        if (! $settings->registrationOpen()) {
            return view('participant.closed');
        }

        return view('participant.register', [
            'privacyNotice' => $settings->privacyNotice(),
            'retentionDeadline' => $settings->retentionDeadline(),
            'contributionAmount' => $settings->contributionAmount(),
        ]);
    }

    public function store(RegisterRequest $request, Settings $settings, RegistrationService $registrations): RedirectResponse
    {
        if (! $settings->registrationOpen()) {
            return redirect()->route('participant.register');
        }

        $result = $registrations->register([
            'full_name' => $request->validated('full_name'),
            'phone_number' => $request->normalizedPhoneNumber(),
            'public_display_consent' => $request->boolean('public_display_consent'),
        ], $request->file('document'));

        $request->session()->put(self::SUCCESS_SESSION_KEY, [
            'reference' => $result['participant']->registration_reference,
            'token' => $result['token'],
        ]);

        return redirect()->route('participant.success', $result['participant']->registration_reference);
    }

    /**
     * The confirmation page is only available in the session that completed
     * the registration; knowing the reference alone is not enough.
     */
    public function success(Request $request, string $reference): View
    {
        $completed = $request->session()->get(self::SUCCESS_SESSION_KEY);

        abort_unless(
            is_array($completed) && hash_equals((string) ($completed['reference'] ?? ''), $reference),
            404,
        );

        $participant = Participant::query()
            ->where('registration_reference', $reference)
            ->firstOrFail(['id', 'full_name', 'registration_reference']);

        return view('participant.success', [
            'participant' => $participant,
            'editUrl' => route('participant.edit', $completed['token']),
        ]);
    }
}
