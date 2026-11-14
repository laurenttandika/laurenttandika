<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateParticipantPasswordRequest;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Contribution;
use App\Models\Participant;
use App\Services\ActivityLogger;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Settings $settings): View
    {
        Gate::authorize('manage-settings');

        return view('admin.settings.edit', [
            'settings' => $settings,
            'participantCount' => Participant::query()->count(),
        ]);
    }

    public function update(UpdateSettingsRequest $request, Settings $settings, ActivityLogger $activity): RedirectResponse
    {
        $new = [
            'app_name' => $request->validated('app_name'),
            'contribution_amount' => (string) $request->validated('contribution_amount'),
            'registration_open' => $request->boolean('registration_open') ? '1' : '0',
            'participant_editing_enabled' => $request->boolean('participant_editing_enabled') ? '1' : '0',
            'public_contributions_visible' => $request->boolean('public_contributions_visible') ? '1' : '0',
            'trip_date' => $request->validated('trip_date'),
            'retention_deadline' => $request->validated('retention_deadline'),
            'privacy_notice' => $request->validated('privacy_notice'),
        ];

        DB::transaction(function () use ($request, $settings, $activity, $new) {
            $old = [];
            $changed = [];

            foreach ($new as $key => $value) {
                $current = $settings->get($key);

                if ($current !== $value) {
                    $old[$key] = $current;
                    $changed[$key] = $value;
                    $settings->set($key, $value);
                }
            }

            if ($request->boolean('apply_to_existing')) {
                $updated = Contribution::query()->update(['required_amount' => (int) $new['contribution_amount']]);
                $changed['applied_to_existing_participants'] = $updated;
            }

            if ($changed !== []) {
                $activity->log('settings.updated', null, $old, $changed);
            }
        });

        return redirect()->route('admin.settings.edit')->with('success', 'Mipangilio imehifadhiwa.');
    }

    public function updateParticipantPassword(UpdateParticipantPasswordRequest $request, Settings $settings, ActivityLogger $activity): RedirectResponse
    {
        $settings->setParticipantPassword($request->validated('participant_password'));

        $activity->log('settings.participant_password_changed');

        return redirect()->route('admin.settings.edit')
            ->with('success', 'Nenosiri la washiriki limebadilishwa. Washiriki wote watahitaji kuweka nenosiri jipya.');
    }
}
