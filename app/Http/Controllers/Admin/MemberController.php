<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMemberRequest;
use App\Models\Member;
use App\Models\Participant;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Member::class);

        $search = mb_substr(trim($request->string('q')->toString()), 0, 100);

        return view('admin.members.index', [
            'search' => $search,
            'members' => Member::query()
                ->search($search)
                ->withCount('participations')
                ->addSelect(['total_paid' => Participant::query()
                    ->selectRaw('coalesce(sum('.Participant::PAID_AMOUNT_SQL.'), 0)')
                    ->whereColumn('participants.member_id', 'members.id')])
                ->orderBy('full_name')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }

    public function show(Member $member): View
    {
        Gate::authorize('view', $member);

        return view('admin.members.show', [
            'member' => $member,
            'participations' => $member->participations()
                ->withPaidAmount()
                ->with('event')
                ->latest('registered_at')
                ->get(),
        ]);
    }

    public function update(UpdateMemberRequest $request, Member $member, ActivityLogger $activity): RedirectResponse
    {
        $member->fill([
            'full_name' => $request->validated('full_name'),
            'phone_number' => $request->normalizedPhoneNumber(),
        ]);

        $old = array_intersect_key($member->getOriginal(), $member->getDirty());
        $member->save();
        $changes = $member->getChanges();
        unset($changes['updated_at']);

        if ($changes !== []) {
            $activity->log('member.updated', $member, $old, $changes);
        }

        return redirect()->route('admin.members.show', $member)->with('success', 'Imehifadhiwa.');
    }

    /**
     * Put the member's password back to the default (12345678); existing
     * sessions end. Sensitive actions need verification again afterwards.
     */
    public function resetPassword(Member $member, ActivityLogger $activity): RedirectResponse
    {
        Gate::authorize('update', $member);

        abort_if($member->phone_number === null, 422, 'Ongeza namba ya simu kwanza.');

        $password = $member->resetToDefaultPassword();

        $activity->log('member.password_reset', $member);

        return redirect()->route('admin.members.show', $member)
            ->with('success', "Nenosiri limerudishwa kuwa: {$password}.");
    }

    /**
     * Administrator-assisted verification: confirm (for example in person or
     * by calling the member's phone) that the account holder controls their
     * personal password, which unlocks sensitive actions such as replacing
     * documents and changing the phone number.
     */
    public function verify(Member $member, ActivityLogger $activity): RedirectResponse
    {
        Gate::authorize('update', $member);

        if ($member->uses_default_password) {
            return redirect()->route('admin.members.show', $member)
                ->with('status', 'Mwanachama aweke kwanza nenosiri lake binafsi (si '.Member::DEFAULT_PASSWORD.'), kisha umthibitishe.');
        }

        $member->forceFill(['verified_at' => now()])->save();

        $activity->log('member.verified', $member);

        return redirect()->route('admin.members.show', $member)->with('success', 'Akaunti imethibitishwa.');
    }
}
