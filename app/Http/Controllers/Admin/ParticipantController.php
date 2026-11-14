<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateParticipantRequest;
use App\Models\Participant;
use App\Services\ActivityLogger;
use App\Services\IdentityDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ParticipantController extends Controller
{
    public function show(Participant $participant): View
    {
        Gate::authorize('view', $participant);

        $participant->load([
            'event',
            'member',
            'identityDocument',
            'payments' => fn ($query) => $query->with(['recorder:id,name', 'reverser:id,name'])->latest('payment_date')->latest('id'),
        ]);

        return view('admin.participants.show', [
            'participant' => $participant,
            'event' => $participant->event,
            'summary' => $participant->contributionSummary(),
            'activity' => $participant->activityLogs()->with(['admin:id,name', 'member:id,full_name'])->latest('id')->limit(30)->get(),
        ]);
    }

    public function edit(Participant $participant): View
    {
        Gate::authorize('update', $participant);

        $participant->load(['event', 'member', 'identityDocument']);

        return view('admin.participants.edit', ['participant' => $participant, 'event' => $participant->event]);
    }

    public function update(UpdateParticipantRequest $request, Participant $participant, IdentityDocuments $documents, ActivityLogger $activity): RedirectResponse
    {
        DB::transaction(function () use ($request, $participant, $documents, $activity) {
            $member = $participant->member;
            $member->fill([
                'full_name' => $request->validated('full_name'),
                'phone_number' => $request->normalizedPhoneNumber(),
            ]);

            $participant->public_display_consent = $request->boolean('public_display_consent');

            if ($participant->event->contribution_mode->hasObligation()) {
                $participant->expected_amount = (int) $request->validated('expected_amount');
            }

            if ($participant->isDirty('public_display_consent')) {
                $participant->consent_recorded_at = now();
            }

            $old = array_intersect_key([...$member->getOriginal(), ...$participant->getOriginal()], [...$member->getDirty(), ...$participant->getDirty()]);
            $member->save();
            $participant->save();
            $changes = [...$member->getChanges(), ...$participant->getChanges()];
            unset($changes['updated_at']);

            if ($changes !== []) {
                $activity->log('participant.updated', $participant, $old, $changes);
            }

            if ($request->validated('document') !== null) {
                $documents->store($participant, $request->validated('document'));
                $activity->log('participant.document_replaced', $participant);
            }
        });

        return redirect()->route('admin.participants.show', $participant)->with('success', 'Imehifadhiwa.');
    }

    public function document(Request $request, Participant $participant, IdentityDocuments $documents, ActivityLogger $activity): StreamedResponse
    {
        Gate::authorize('viewDocument', $participant);

        $document = $participant->identityDocument;

        abort_if($document === null || ! $documents->exists($document), 404);

        $download = $request->boolean('download');

        $activity->log('participant.document_viewed', $participant, newValues: ['download' => $download]);

        return $documents->response($document, $download);
    }
}
