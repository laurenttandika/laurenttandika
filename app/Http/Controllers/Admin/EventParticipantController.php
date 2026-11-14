<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContributionStatus;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreParticipantRequest;
use App\Models\Event;
use App\Models\Member;
use App\Models\Participant;
use App\Services\PaymentService;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class EventParticipantController extends Controller
{
    public function index(Request $request, Event $event): View
    {
        Gate::authorize('view', $event);

        $search = mb_substr(trim($request->string('q')->toString()), 0, 100);
        $status = ContributionStatus::tryFrom($request->string('status')->toString());

        $participants = $event->approvedParticipants()
            ->withPaidAmount()
            ->with(['member', 'documents:id,participant_id,type'])
            ->search($search, includePrivateFields: true)
            ->when($status, fn ($query, ContributionStatus $status) => $query->whereContributionStatus($status, $event->isPastContributionDeadline()))
            ->latest('registered_at')
            ->paginate(25)
            ->withQueryString();

        return view('admin.participants.index', [
            'event' => $event,
            'participants' => $participants,
            'search' => $search,
            'status' => $status,
            'pendingCount' => $event->participants()->withStatus(MembershipStatus::Pending)->count(),
        ]);
    }

    public function create(Event $event): View
    {
        Gate::authorize('addParticipant', $event);

        return view('admin.participants.create', [
            'event' => $event,
            'members' => Member::query()
                ->whereDoesntHave('participations', fn ($query) => $query->where('event_id', $event->id))
                ->orderBy('full_name')
                ->get(['id', 'uuid', 'full_name', 'phone_number']),
        ]);
    }

    /**
     * Add a member to the event, optionally recording a first payment.
     */
    public function store(StoreParticipantRequest $request, Event $event, RegistrationService $registrations, PaymentService $payments): RedirectResponse
    {
        if (! Cache::add('quick-add:'.$request->validated('uuid'), true, now()->addDay())) {
            return redirect()->route('admin.events.participants.create', $event)->with('status', 'Taarifa hizi zilisharekodiwa.');
        }

        try {
            $participant = $this->addParticipant($request, $event, $registrations, $payments);
        } catch (Throwable $exception) {
            Cache::forget('quick-add:'.$request->validated('uuid'));

            throw $exception;
        }

        $paid = $request->filled('payment_amount') ? ' — TZS '.number_format((int) $request->validated('payment_amount')) : '';

        return redirect()->route('admin.events.participants.create', $event)
            ->with('success', Str::limit($participant->member->full_name, 60).' ameongezwa'.$paid.'.');
    }

    private function addParticipant(StoreParticipantRequest $request, Event $event, RegistrationService $registrations, PaymentService $payments): Participant
    {
        $admin = $request->user();

        return DB::transaction(function () use ($request, $event, $registrations, $payments, $admin) {
            $participant = $registrations->register($event, [
                'member' => $request->selectedMember(),
                'full_name' => $request->validated('full_name'),
                'phone_number' => $request->normalizedPhoneNumber(),
                'expected_amount' => $request->validated('expected_amount'),
                'public_display_consent' => $request->boolean('public_display_consent'),
            ], $request->uploadedDocuments(), $admin);

            if ($request->filled('payment_amount')) {
                $payments->record($participant, $admin, [
                    'uuid' => $request->validated('uuid'),
                    'amount' => (int) $request->validated('payment_amount'),
                    'payment_method' => $request->validated('payment_method'),
                    'payment_date' => $request->validated('payment_date'),
                    'payment_reference' => $request->validated('payment_reference'),
                ]);
            }

            return $participant;
        });
    }
}
