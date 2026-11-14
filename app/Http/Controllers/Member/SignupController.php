<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\SignupRequest;
use App\Models\Member;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * New people create their own account with their phone number and a
 * password of their choice. Existing members already have an account.
 */
class SignupController extends Controller
{
    public function create(): View
    {
        return view('member.signup');
    }

    public function store(SignupRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $member = new Member([
            'full_name' => $request->validated('full_name'),
            'phone_number' => $request->normalizedPhoneNumber(),
        ]);
        $member->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
            'last_login_at' => now(),
        ])->save();

        Auth::guard('member')->login($member);
        $request->session()->regenerate();

        $activity->log('member.signed_up', $member, member: $member);

        return redirect()->intended(route('member.dashboard'))->with('success', 'Karibu! Akaunti yako iko tayari.');
    }
}
