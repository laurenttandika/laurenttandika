<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MembershipStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectApplicationRequest;
use App\Models\Event;
use App\Models\Participant;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * "Maombi ya Kujiunga": administrators review event applications.
 */
class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Event::class);

        $status = MembershipStatus::tryFrom($request->string('hali')->toString()) ?? MembershipStatus::Pending;
        $event = Event::query()->where('slug', $request->string('tukio')->toString())->first();

        $applications = Participant::query()
            ->withStatus($status)
            ->when($event, fn ($query, Event $event) => $query->where('event_id', $event->id))
            ->with(['member', 'event', 'documents', 'reviewer:id,name'])
            ->latest('registered_at')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.applications.index', [
            'applications' => $applications,
            'status' => $status,
            'event' => $event,
            'events' => Event::query()->orderBy('name')->get(['id', 'slug', 'name']),
            'counts' => Participant::query()
                ->when($event, fn ($query, Event $event) => $query->where('event_id', $event->id))
                ->selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status'),
        ]);
    }

    public function approve(Participant $participant, RegistrationService $registrations): RedirectResponse
    {
        Gate::authorize('review', $participant);

        if (! $participant->isApproved()) {
            $registrations->approve($participant, request()->user());
        }

        return back()->with('success', Str::limit($participant->member->full_name, 60).' ameidhinishwa kujiunga na '.$participant->event->name.'.');
    }

    public function reject(RejectApplicationRequest $request, Participant $participant, RegistrationService $registrations): RedirectResponse
    {
        if (! $participant->isPending()) {
            return back()->with('status', 'Maombi yaliyokwisha idhinishwa au kukataliwa hayawezi kukataliwa tena.');
        }

        $registrations->reject($participant, $request->user(), $request->validated('rejection_reason'));

        return back()->with('success', 'Maombi ya '.Str::limit($participant->member->full_name, 60).' yamekataliwa.');
    }
}
