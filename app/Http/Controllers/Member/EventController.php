<?php

namespace App\Http\Controllers\Member;

use App\Enums\DocumentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Member\UpdateParticipationRequest;
use App\Models\Event;
use App\Models\Member;
use App\Models\Participant;
use App\Services\ActivityLogger;
use App\Services\IdentityDocuments;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * A member's own place in an event: application status, contributions
 * and the documents the event requires.
 */
class EventController extends Controller
{
    public function show(Request $request, Event $event): View
    {
        $participant = $this->participation($request, $event);

        abort_if($participant === null, 404);

        $participant->load([
            'documents',
            'payments' => fn ($query) => $query->valid()->latest('payment_date')->latest('id'),
        ]);

        /** @var Member $member */
        $member = $request->user('member');

        return view('member.event', [
            'event' => $event,
            'participant' => $participant,
            'summary' => $participant->contributionSummary(),
            'missingDocuments' => $participant->missingDocumentTypes(),
            'canReplaceDocuments' => $event->editing_enabled && $member->canManageSensitiveDetails(),
        ]);
    }

    /**
     * Update public display consent and upload documents. Missing documents
     * can always be uploaded; replacing an uploaded document needs a verified
     * account, because shared default passwords are not proof of identity.
     */
    public function update(UpdateParticipationRequest $request, Event $event, IdentityDocuments $documents, ActivityLogger $activity): RedirectResponse
    {
        $participant = $this->participation($request, $event);

        abort_if($participant === null, 404);

        /** @var Member $member */
        $member = $request->user('member');
        $uploads = $request->uploadedDocuments();

        foreach (array_keys($uploads) as $type) {
            $type = DocumentType::from($type);

            if ($participant->document($type) !== null && ! ($event->editing_enabled && $member->canManageSensitiveDetails())) {
                return back()->withErrors([
                    $type->inputName() => 'Kwa usalama, kubadilisha '.mb_strtolower($event->documentLabel($type)).' kilichopakiwa kunahitaji uthibitisho wa msimamizi. Tafadhali wasiliana na msimamizi.',
                ]);
            }
        }

        DB::transaction(function () use ($request, $participant, $documents, $activity, $member, $uploads) {
            $participant->public_display_consent = $request->boolean('public_display_consent');
            $changes = [];

            if ($participant->isDirty('public_display_consent')) {
                $participant->consent_recorded_at = now();
                $changes['public_display_consent'] = $participant->public_display_consent;
                $participant->save();
            }

            foreach ($uploads as $type => $file) {
                $replaced = $participant->document(DocumentType::from($type)) !== null;
                $documents->store($participant, $file, DocumentType::from($type));
                $changes[$replaced ? 'document_replaced' : 'document_uploaded'][] = $type;
            }

            if ($changes !== []) {
                $activity->log('participant.self_updated', $participant, newValues: $changes, member: $member);
            }
        });

        return redirect()->route('member.events.show', $event)->with('success', 'Imehifadhiwa.');
    }

    private function participation(Request $request, Event $event): ?Participant
    {
        return $event->participants()->where('member_id', $request->user('member')->id)->first();
    }
}
