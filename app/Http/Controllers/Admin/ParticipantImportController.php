<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportParticipantsRequest;
use App\Models\Event;
use App\Services\ParticipantImporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Import participants into an event from Excel or CSV. Imported people are
 * approved straight away; new accounts get the default password 12345678.
 */
class ParticipantImportController extends Controller
{
    public function create(Event $event): View
    {
        Gate::authorize('addParticipant', $event);

        return view('admin.participants.import', ['event' => $event]);
    }

    public function store(ImportParticipantsRequest $request, Event $event, ParticipantImporter $importer): RedirectResponse
    {
        $result = $importer->import($event, $request->validated('file'), $request->user());

        $added = $result['created'] + $result['linked'];
        $message = "Wameongezwa {$added} (akaunti mpya {$result['created']}, waliokuwa na akaunti {$result['linked']}).";

        if ($result['approved'] > 0) {
            $message .= " Maombi {$result['approved']} yaliyokuwa yakisubiri yameidhinishwa.";
        }

        if ($result['duplicates'] > 0) {
            $message .= " {$result['duplicates']} walikuwepo tayari.";
        }

        return redirect()->route('admin.events.participants.import', $event)
            ->with('success', $message)
            ->with('skippedRows', $result['skipped']);
    }
}
