<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\LoginRequest;
use App\Models\Member;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('member.login');
    }

    public function store(LoginRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $phone = $request->normalizedPhoneNumber();

        if ($phone === null || ! Auth::guard('member')->attempt(['phone_number' => $phone, 'password' => $request->validated('password')], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('phone_number'))
                ->withErrors(['phone_number' => 'Namba ya simu au nenosiri si sahihi.']);
        }

        $request->session()->regenerate();

        /** @var Member $member */
        $member = Auth::guard('member')->user();
        $member->forceFill(['last_login_at' => now()])->save();

        $activity->log('member.login', $member, member: $member);

        if ($member->must_change_password) {
            return redirect()->route('member.password.edit');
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
}
