<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\AccessRequest;
use App\Services\ParticipantAccess;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AccessController extends Controller
{
    public function create(Settings $settings): View
    {
        return view('participant.access', [
            'isConfigured' => $settings->hasParticipantPassword(),
            'registrationOpen' => $settings->registrationOpen(),
        ]);
    }

    public function store(AccessRequest $request, Settings $settings, ParticipantAccess $access): RedirectResponse
    {
        if (! $settings->checkParticipantPassword($request->validated('password'))) {
            return back()->withErrors(['password' => 'Nenosiri si sahihi. Tafadhali jaribu tena.']);
        }

        $intended = $request->session()->pull('participant.intended');

        $access->grant($request->session());

        if (is_string($intended) && str_starts_with($intended, url('/').'/')) {
            return redirect()->to($intended);
        }

        return redirect()->route('participant.register');
    }
}
