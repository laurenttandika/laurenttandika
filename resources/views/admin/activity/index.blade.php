<x-layouts.admin title="Kumbukumbu za Shughuli">
    <x-page-heading title="Kumbukumbu za Shughuli" subtitle="Rekodi za mabadiliko yote muhimu kwenye mfumo." />

    <form method="GET" class="card mb-4 flex flex-col gap-3 p-4 sm:flex-row">
        <label for="action" class="sr-only">Aina ya shughuli</label>
        <select id="action" name="action" class="form-input sm:w-80">
            <option value="">Shughuli zote</option>
            @foreach ($actions as $key => $label)
                <option value="{{ $key }}" @selected($action === $key)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn-primary">Chuja</button>
    </form>

    <div class="card">
        <ul class="divide-y divide-stone-100">
            @forelse ($logs as $log)
                <li class="px-5 py-4 text-sm">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <p class="font-semibold">{{ $log->actionLabel() }}</p>
                        <p class="text-xs text-stone-500">{{ $log->created_at->format('d/m/Y H:i:s') }}</p>
                    </div>
                    <p class="text-xs text-stone-500">
                        {{ $log->actorName() }}
                        @if ($log->subject instanceof \App\Models\Participant)
                            · <a href="{{ route('admin.participants.show', $log->subject) }}" class="text-burgundy-700 hover:underline">{{ $log->subject->full_name }}</a>
                        @elseif ($log->subject instanceof \App\Models\Event)
                            · <a href="{{ route('admin.events.show', $log->subject) }}" class="text-burgundy-700 hover:underline">{{ $log->subject->name }}</a>
                        @elseif ($log->subject instanceof \App\Models\Member)
                            · <a href="{{ route('admin.members.show', $log->subject) }}" class="text-burgundy-700 hover:underline">{{ $log->subject->full_name }}</a>
                        @elseif ($log->subject instanceof \App\Models\Admin)
                            · {{ $log->subject->name }}
                        @endif
                        @if ($log->ip_address) · IP {{ $log->ip_address }} @endif
                    </p>
                    @include('admin.activity._changes', ['log' => $log])
                </li>
            @empty
                <li class="px-5 py-8 text-center text-stone-500">Hakuna kumbukumbu.</li>
            @endforelse
        </ul>
    </div>

    <div class="mt-6">{{ $logs->links() }}</div>
</x-layouts.admin>
