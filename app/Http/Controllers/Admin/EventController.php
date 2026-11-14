<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ContributionMode;
use App\Enums\DocumentRequirement;
use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\EventRequest;
use App\Models\Event;
use App\Models\Payment;
use App\Services\ActivityLogger;
use App\Services\ContributionStatistics;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class EventController extends Controller
{
    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('admin.events.form', [
            'event' => new Event([
                'contribution_mode' => ContributionMode::Voluntary,
                'document_requirement' => DocumentRequirement::None,
                'is_published' => true,
                'registration_open' => true,
                'editing_enabled' => true,
                'public_list' => true,
                'show_expenses' => true,
            ]),
        ]);
    }

    public function store(EventRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $event = new Event($request->eventAttributes());
        $event->slug = $request->slug();
        $event->save();

        $activity->log('event.created', $event, newValues: ['name' => $event->name, 'contribution_mode' => $event->contribution_mode->value]);

        return redirect()->route('admin.events.show', $event)->with('success', 'Tukio limeundwa.');
    }

    public function show(Event $event, ContributionStatistics $statistics): View
    {
        Gate::authorize('view', $event);

        return view('admin.events.show', [
            'event' => $event,
            'totals' => $statistics->totals($event),
            'pendingCount' => $event->participants()->withStatus(MembershipStatus::Pending)->count(),
            'recentPayments' => Payment::query()
                ->whereHas('participant', fn ($query) => $query->where('event_id', $event->id))
                ->with(['participant.member:id,full_name', 'participant:id,uuid,member_id'])
                ->latest('id')
                ->limit(8)
                ->get(),
        ]);
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('admin.events.form', ['event' => $event]);
    }

    public function update(EventRequest $request, Event $event, ActivityLogger $activity): RedirectResponse
    {
        DB::transaction(function () use ($request, $event, $activity) {
            $event->fill($request->eventAttributes());

            if ($request->slug() !== null) {
                $event->slug = $request->slug();
            }

            $old = array_intersect_key($event->getOriginal(), $event->getDirty());
            $event->save();
            $changes = $event->getChanges();
            unset($changes['updated_at']);

            if ($request->boolean('apply_to_existing') && $event->contribution_mode === ContributionMode::Fixed) {
                $changes['applied_to_existing_participants'] = $event->participants()->update(['expected_amount' => $event->default_amount]);
            }

            if ($changes !== []) {
                $activity->log('event.updated', $event, $old, $changes);
            }
        });

        return redirect()->route('admin.events.edit', $event)->with('success', 'Mipangilio imehifadhiwa.');
    }
}
