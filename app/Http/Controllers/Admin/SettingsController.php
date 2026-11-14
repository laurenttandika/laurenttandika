<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Services\ActivityLogger;
use App\Services\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Settings $settings): View
    {
        Gate::authorize('manage-settings');

        return view('admin.settings.edit', ['settings' => $settings]);
    }

    public function update(UpdateSettingsRequest $request, Settings $settings, ActivityLogger $activity): RedirectResponse
    {
        $old = [];
        $changed = [];

        foreach (['app_name', 'privacy_notice'] as $key) {
            $value = $request->validated($key);

            if ($settings->get($key) !== $value) {
                $old[$key] = $settings->get($key);
                $changed[$key] = $value;
                $settings->set($key, $value);
            }
        }

        if ($changed !== []) {
            $activity->log('settings.updated', null, $old, $changed);
        }

        return redirect()->route('admin.settings.edit')->with('success', 'Imehifadhiwa.');
    }
}
