<?php

namespace App\Http\Controllers\Participant;

use App\Http\Controllers\Controller;
use App\Http\Requests\Participant\UpdateOwnRegistrationRequest;
use App\Services\ActivityLogger;
use App\Services\EditTokens;
use App\Services\IdentityDocuments;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SelfEditController extends Controller
{
    public function edit(string $token, EditTokens $tokens, Settings $settings): View
    {
        $editToken = $tokens->resolve($token);

        abort_if($editToken === null, 404);

        if (! $settings->participantEditingEnabled()) {
            return view('participant.editing-disabled');
        }

        $participant = $editToken->participant->load('identityDocument');

        return view('participant.edit', [
            'participant' => $participant,
            'token' => $token,
            'summary' => $participant->contributionSummary(),
        ]);
    }

    public function update(
        UpdateOwnRegistrationRequest $request,
        string $token,
        Settings $settings,
        IdentityDocuments $documents,
        ActivityLogger $activity,
    ): RedirectResponse {
        $editToken = $request->editToken();

        abort_unless($settings->participantEditingEnabled(), 403, 'Uhariri wa usajili umesitishwa kwa sasa.');

        $participant = $editToken->participant;

        DB::transaction(function () use ($request, $participant, $documents, $activity) {
            $consent = $request->boolean('public_display_consent');

            $participant->fill([
                'full_name' => $request->validated('full_name'),
                'phone_number' => $request->normalizedPhoneNumber(),
                'public_display_consent' => $consent,
            ]);

            if ($participant->isDirty('public_display_consent')) {
                $participant->consent_recorded_at = now();
            }

            $old = array_intersect_key($participant->getOriginal(), $participant->getDirty());
            $participant->save();

            $changes = $participant->getChanges();

            if ($request->hasFile('document')) {
                $documents->store($participant, $request->file('document'));
                $changes['document_replaced'] = true;
            }

            unset($changes['updated_at']);

            if ($changes !== []) {
                $activity->log('participant.self_updated', $participant, $old, $changes);
            }
        });

        return redirect()->route('participant.edit', $token)
            ->with('success', 'Mabadiliko yako yamehifadhiwa.');
    }
}
