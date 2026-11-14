<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member\UpdateProfileRequest;
use App\Models\Member;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('member.profile', ['member' => $request->user('member')]);
    }

    public function update(UpdateProfileRequest $request, ActivityLogger $activity): RedirectResponse
    {
        /** @var Member $member */
        $member = $request->user('member');

        $member->fill([
            'full_name' => $request->validated('full_name'),
            'email' => $request->validated('email'),
        ]);

        if ($member->canManageSensitiveDetails()) {
            $member->phone_number = $request->normalizedPhoneNumber();
        }

        $old = array_intersect_key($member->getOriginal(), $member->getDirty());
        $member->save();
        $changes = $member->getChanges();
        unset($changes['updated_at']);

        if ($changes !== []) {
            $activity->log('member.profile_updated', $member, $old, $changes, member: $member);
        }

        return redirect()->route('member.profile.edit')->with('success', 'Imehifadhiwa.');
    }
}
