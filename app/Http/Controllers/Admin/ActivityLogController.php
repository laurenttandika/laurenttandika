<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Participant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('view-activity-logs');

        $action = $request->string('action')->toString();

        return view('admin.activity.index', [
            'logs' => ActivityLog::query()
                ->with(['admin:id,name', 'member:id,full_name', 'subject' => fn ($morph) => $morph->morphWith([Participant::class => ['member']])])
                ->when(array_key_exists($action, ActivityLog::ACTION_LABELS), fn ($query) => $query->where('action', $action))
                ->latest('id')
                ->paginate(40)
                ->withQueryString(),
            'action' => $action,
            'actions' => ActivityLog::ACTION_LABELS,
        ]);
    }
}
