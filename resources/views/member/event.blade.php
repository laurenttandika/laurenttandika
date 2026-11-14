@php use App\Support\Money; @endphp
<x-layouts.public :title="$event->name" narrow>
    <x-member-nav />

    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
        <h1 class="heading-serif text-3xl">{{ $event->name }}</h1>
        <span class="font-mono text-xs text-stone-500">{{ $participant->registration_reference }}</span>
    </div>

    <x-deadlines :event="$event" :registration="false" class="mb-4" />

    <div class="card mb-6 grid grid-cols-3 divide-x divide-stone-100 text-center">
        <div class="p-4">
            <p class="text-xs text-stone-500">Kilicholipwa</p>
            <p class="mt-1 font-bold text-emerald-700 tabular-nums">{{ Money::tzs($summary->paidAmount) }}</p>
        </div>
        @if ($summary->hasObligation())
            <div class="p-4">
                <p class="text-xs text-stone-500">{{ $event->contribution_mode->expectedLabel() }}</p>
                <p class="mt-1 font-bold tabular-nums">{{ Money::tzs($summary->expectedAmount) }}</p>
            </div>
            <div class="p-4">
                <p class="text-xs text-stone-500">{{ $summary->credit() > 0 ? 'Ziada' : 'Salio' }}</p>
                <p class="mt-1 font-bold tabular-nums">{{ Money::tzs($summary->credit() ?: $summary->balance()) }}</p>
            </div>
        @endif
    </div>

    <section class="card mb-6">
        <h2 class="border-b border-stone-200 px-4 py-3 font-semibold">Malipo</h2>
        <ul class="divide-y divide-stone-100">
            @forelse ($participant->payments as $payment)
                <li class="flex items-center justify-between px-4 py-3 text-sm">
                    <span>{{ $payment->payment_date->format('d/m/Y') }} · {{ $payment->payment_method->label() }}</span>
                    <span class="font-semibold tabular-nums">{{ Money::tzs($payment->amount) }}</span>
                </li>
            @empty
                <li class="px-4 py-5 text-center text-sm text-stone-500">Hakuna malipo bado.</li>
            @endforelse
        </ul>
    </section>

    <form method="POST" action="{{ route('member.events.update', $event) }}" enctype="multipart/form-data" class="card space-y-4 p-6" x-data="submitOnce()" @submit="submit">
        @csrf
        @method('PUT')
        <label class="flex items-start gap-3 text-sm">
            <input type="hidden" name="public_display_consent" value="0">
            <input type="checkbox" name="public_display_consent" value="1" class="form-checkbox" @checked(old('public_display_consent', $participant->public_display_consent))>
            <span>Onyesha jina langu kwenye orodha ya michango</span>
        </label>

        @if ($event->requires_id)
            @if ($participant->identityDocument)
                <p class="flex items-center gap-2 text-sm text-emerald-700"><x-icon name="check" class="size-4" /> Kitambulisho kimepokelewa</p>
            @endif
            @if ($event->editing_enabled)
                @include('member._document-input', ['required' => false])
            @endif
        @endif

        <button type="submit" class="btn-primary" :disabled="submitting">Hifadhi</button>
    </form>
</x-layouts.public>
