<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContributionStatus;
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
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Participant::class);

        $search = mb_substr(trim($request->string('q')->toString()), 0, 100);
        $status = ContributionStatus::tryFrom($request->string('status')->toString());

        $participants = Participant::query()
            ->withContributionTotals()
            ->with('identityDocument:id,participant_id')
            ->search($search, includePrivateFields: true)
            ->when($status, fn ($query, ContributionStatus $status) => $query->whereContributionStatus($status))
            ->latest('registered_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.participants.index', [
            'participants' => $participants,
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function show(Participant $participant): View
    {
        Gate::authorize('view', $participant);

        $participant->load([
            'identityDocument',
            'contribution',
            'payments' => fn ($query) => $query->with(['recorder:id,name', 'reverser:id,name'])->latest('payment_date')->latest('id'),
            'editTokens' => fn ($query) => $query->latest('id'),
        ]);

        return view('admin.participants.show', [
            'participant' => $participant,
            'summary' => $participant->contributionSummary(),
            'activity' => $participant->activityLogs()->with('admin:id,name')->latest('id')->limit(30)->get(),
            'activeEditToken' => $participant->editTokens->first(fn ($token) => $token->isActive()),
            'newEditLink' => session('new_edit_link'),
        ]);
    }

    public function edit(Participant $participant): View
    {
        Gate::authorize('update', $participant);

        $participant->load(['identityDocument', 'contribution']);

        return view('admin.participants.edit', [
            'participant' => $participant,
        ]);
    }

    public function update(UpdateParticipantRequest $request, Participant $participant, IdentityDocuments $documents, ActivityLogger $activity): RedirectResponse
    {
        DB::transaction(function () use ($request, $participant, $documents, $activity) {
            $participant->fill([
                'full_name' => $request->validated('full_name'),
                'phone_number' => $request->normalizedPhoneNumber(),
                'public_display_consent' => $request->boolean('public_display_consent'),
            ]);

            if ($participant->isDirty('public_display_consent')) {
                $participant->consent_recorded_at = now();
            }

            $old = array_intersect_key($participant->getOriginal(), $participant->getDirty());
            $participant->save();
            $changes = $participant->getChanges();
            unset($changes['updated_at']);

            $contribution = $participant->contribution()->firstOrNew();
            $requiredAmount = (int) $request->validated('required_amount');

            if ($contribution->required_amount !== $requiredAmount) {
                $old['required_amount'] = $contribution->required_amount;
                $changes['required_amount'] = $requiredAmount;
                $contribution->required_amount = $requiredAmount;
                $contribution->save();
            }

            if ($changes !== []) {
                $activity->log('participant.updated', $participant, $old, $changes);
            }

            if ($request->hasFile('document')) {
                $documents->store($participant, $request->file('document'));
                $activity->log('participant.document_replaced', $participant);
            }
        });

        return redirect()->route('admin.participants.show', $participant)
            ->with('success', 'Taarifa za mshiriki zimehifadhiwa.');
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
