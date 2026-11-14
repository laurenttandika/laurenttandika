<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Participant;
use App\Services\ActivityLogger;
use App\Services\EditTokens;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EditLinkController extends Controller
{
    /**
     * Revoke all existing edit links and issue a new one. The new link is
     * shown to the administrator exactly once.
     */
    public function store(Request $request, Participant $participant, EditTokens $tokens, ActivityLogger $activity): RedirectResponse
    {
        Gate::authorize('regenerateEditLink', $participant);

        $request->validate([
            'identity_verified' => ['accepted'],
        ], [
            'identity_verified.accepted' => 'Thibitisha kwanza utambulisho wa mshiriki kabla ya kutengeneza kiungo kipya.',
        ]);

        $token = DB::transaction(function () use ($participant, $tokens, $activity) {
            $token = $tokens->issue($participant);
            $activity->log('participant.edit_link_regenerated', $participant);

            return $token;
        });

        return redirect()->route('admin.participants.show', $participant)
            ->with('new_edit_link', route('participant.edit', $token))
            ->with('success', 'Kiungo kipya cha kuhariri kimetengenezwa. Viungo vya zamani havifanyi kazi tena.');
    }

    public function destroy(Participant $participant, EditTokens $tokens, ActivityLogger $activity): RedirectResponse
    {
        Gate::authorize('regenerateEditLink', $participant);

        $tokens->revokeAll($participant);
        $activity->log('participant.edit_link_revoked', $participant);

        return redirect()->route('admin.participants.show', $participant)
            ->with('success', 'Viungo vyote vya kuhariri vya mshiriki huyu vimesitishwa.');
    }
}
