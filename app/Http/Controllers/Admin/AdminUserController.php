<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminRequest;
use App\Http\Requests\Admin\UpdateAdminRequest;
use App\Models\Admin;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', Admin::class);

        return view('admin.admins.index', [
            'admins' => Admin::query()->orderByDesc('is_active')->orderBy('name')->get(),
            'roles' => AdminRole::cases(),
        ]);
    }

    public function store(StoreAdminRequest $request, ActivityLogger $activity): RedirectResponse
    {
        $admin = Admin::query()->create([
            ...$request->safe()->only(['name', 'email', 'role', 'password']),
            'is_active' => true,
        ]);

        $activity->log('admin.created', $admin, newValues: $admin->only(['name', 'email', 'role']));

        return redirect()->route('admin.admins.index')->with('success', 'Msimamizi mpya ameongezwa.');
    }

    public function update(UpdateAdminRequest $request, Admin $admin, ActivityLogger $activity): RedirectResponse
    {
        $isActive = $request->boolean('is_active');
        $role = AdminRole::from($request->validated('role'));

        if ($admin->is($request->user()) && (! $isActive || $role !== AdminRole::SuperAdmin)) {
            throw ValidationException::withMessages([
                'role' => 'Huwezi kujiondolea hadhi ya Msimamizi Mkuu au kuzima akaunti yako mwenyewe.',
            ]);
        }

        $admin->fill([
            ...$request->safe()->only(['name', 'email']),
            'role' => $role,
            'is_active' => $isActive,
        ]);

        if (filled($request->validated('password'))) {
            $admin->password = $request->validated('password');
        }

        $old = array_intersect_key($admin->getOriginal(), $admin->getDirty());
        $admin->save();
        $changes = $admin->getChanges();
        unset($changes['updated_at']);

        if ($changes !== []) {
            $activity->log('admin.updated', $admin, $old, $changes);
        }

        return redirect()->route('admin.admins.index')->with('success', 'Taarifa za msimamizi zimehifadhiwa.');
    }
}
