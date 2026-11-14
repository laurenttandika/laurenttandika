<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\UpdatePasswordRequest;
use App\Models\Member;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PasswordController extends Controller
{
    public function edit(Request $request): View
    {
        return view('member.password', ['member' => $request->user('member')]);
    }

    public function update(UpdatePasswordRequest $request, ActivityLogger $activity): RedirectResponse
    {
        /** @var Member $member */
        $member = $request->user('member');

        $member->forceFill([
            'password' => $request->validated('password'),
            'must_change_password' => false,
        ])->save();

        $request->session()->regenerate();

        $activity->log('member.password_changed', $member, member: $member);

        return redirect()->route('member.dashboard')->with('success', 'Nenosiri limebadilishwa.');
    }
}
