<x-layouts.admin title="Wasimamizi">
    <x-page-heading title="Wasimamizi" subtitle="Kila msimamizi ana akaunti yake binafsi." />

    <div class="grid gap-6 xl:grid-cols-3">
        <section class="space-y-3 xl:col-span-2">
            @foreach ($admins as $admin)
                <details class="card group" @if (old('admin_id') == $admin->id) open @endif>
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 p-5">
                        <div>
                            <p class="font-semibold">{{ $admin->name }} @if ($admin->is(auth('admin')->user()))<span class="text-xs text-stone-500">(wewe)</span>@endif</p>
                            <p class="text-sm text-stone-500">{{ $admin->email }} · {{ $admin->role->label() }}</p>
                            <p class="text-xs text-stone-400">Mara ya mwisho kuingia: {{ $admin->last_login_at?->format('d/m/Y H:i') ?? 'Bado' }}</p>
                        </div>
                        <span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-700' => $admin->is_active, 'bg-stone-100 text-stone-500' => ! $admin->is_active])>
                            {{ $admin->is_active ? 'Hai' : 'Amezimwa' }}
                        </span>
                    </summary>
                    <form method="POST" action="{{ route('admin.admins.update', $admin) }}" class="grid gap-4 border-t border-stone-200 p-5 sm:grid-cols-2"
                          x-data="submitOnce('Hifadhi mabadiliko ya msimamizi huyu?')" @submit="submit">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="admin_id" value="{{ $admin->id }}">
                        <div>
                            <label class="form-label" for="name-{{ $admin->id }}">Jina</label>
                            <input id="name-{{ $admin->id }}" name="name" value="{{ $admin->name }}" required maxlength="150" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="email-{{ $admin->id }}">Barua Pepe</label>
                            <input id="email-{{ $admin->id }}" name="email" type="email" value="{{ $admin->email }}" required class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="role-{{ $admin->id }}">Hadhi</label>
                            <select id="role-{{ $admin->id }}" name="role" class="form-input">
                                @foreach ($roles as $role)
                                    <option value="{{ $role->value }}" @selected($admin->role === $role)>{{ $role->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                        <label class="flex items-center gap-3 self-end pb-3 text-sm">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="form-checkbox" @checked($admin->is_active)>
                            Akaunti iko hai
                        </label>
                        <div>
                            <label class="form-label" for="password-{{ $admin->id }}">Nenosiri Jipya <span class="font-normal text-stone-500">(si lazima)</span></label>
                            <input id="password-{{ $admin->id }}" name="password" type="password" autocomplete="new-password" class="form-input">
                        </div>
                        <div>
                            <label class="form-label" for="password_confirmation-{{ $admin->id }}">Rudia Nenosiri</label>
                            <input id="password_confirmation-{{ $admin->id }}" name="password_confirmation" type="password" autocomplete="new-password" class="form-input">
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="btn-primary" :disabled="submitting"><x-icon name="check" class="size-4" /> Hifadhi</button>
                        </div>
                    </form>
                </details>
            @endforeach
        </section>

        <form method="POST" action="{{ route('admin.admins.store') }}" class="card h-fit space-y-4 p-6" x-data="submitOnce()" @submit="submit">
            @csrf
            <h2 class="heading-serif flex items-center gap-2 text-xl"><x-icon name="user-plus" /> Ongeza Msimamizi</h2>
            <div>
                <label for="new_name" class="form-label">Jina</label>
                <input id="new_name" name="name" value="{{ old('admin_id') ? '' : old('name') }}" required maxlength="150" class="form-input">
            </div>
            <div>
                <label for="new_email" class="form-label">Barua Pepe</label>
                <input id="new_email" name="email" type="email" value="{{ old('admin_id') ? '' : old('email') }}" required class="form-input">
            </div>
            <div>
                <label for="new_role" class="form-label">Hadhi</label>
                <select id="new_role" name="role" class="form-input">
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected(($role->value === 'admin'))>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="new_password" class="form-label">Nenosiri</label>
                <input id="new_password" name="password" type="password" required autocomplete="new-password" class="form-input">
                <p class="form-hint">Angalau herufi 10, likiwa na herufi na namba.</p>
            </div>
            <div>
                <label for="new_password_confirmation" class="form-label">Rudia Nenosiri</label>
                <input id="new_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="form-input">
            </div>
            <button type="submit" class="btn-primary w-full" :disabled="submitting"><x-icon name="plus" class="size-4" /> Ongeza</button>
        </form>
    </div>
</x-layouts.admin>
