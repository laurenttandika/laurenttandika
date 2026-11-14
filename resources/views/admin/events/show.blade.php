@php use App\Support\Money; @endphp
<x-layouts.admin :title="$event->name">
    <x-event-tabs :event="$event" />
    <x-deadlines :event="$event" class="-mt-2 mb-4" />

    @if ($event->self_registration)
        @php
            $registrationUrl = $event->registrationUrl();
            $whatsAppText = "Tumsifu Yesu Kristo! Jiunge na {$event->name} kupitia kiungo hiki:\n{$registrationUrl}";
        @endphp
        <section class="card mb-6 p-5 sm:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="min-w-0">
                    <h2 class="heading-serif text-xl">Kiungo cha Usajili</h2>
                    <p class="mt-1 truncate font-mono text-sm text-burgundy-800" title="{{ $registrationUrl }}">{{ $registrationUrl }}</p>
                    @unless ($event->isRegistrationOpen())
                        <p class="mt-1 text-xs font-semibold text-gold-700">Usajili umefungwa kwa sasa.</p>
                    @endunless
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn-secondary" x-data="copyText(@js($registrationUrl))" @click="copy">
                        <x-icon name="copy" class="size-4" /> <span x-text="copied ? 'Kimenakiliwa' : 'Nakili'">Nakili</span>
                    </button>
                    <a href="https://wa.me/?text={{ rawurlencode($whatsAppText) }}" target="_blank" rel="noopener" class="btn-primary bg-emerald-700 hover:bg-emerald-800">
                        <x-icon name="message-circle" class="size-4" /> WhatsApp
                    </a>
                </div>
            </div>
        </section>
    @else
        <p class="mb-6 rounded-xl bg-ivory px-4 py-3 text-sm text-stone-600">
            Kiungo cha usajili (Jiunge) hakijawashwa.
            @can('update', $event)<a href="{{ route('admin.events.edit', $event) }}" class="font-semibold text-burgundy-700 hover:underline">Washa kwenye Mipangilio</a>@endcan
        </p>
    @endif

    <div class="mb-6 flex flex-wrap gap-2">
        @if ($pendingCount > 0)
            <a href="{{ route('admin.applications.index', ['tukio' => $event->slug]) }}" class="btn-gold"><x-icon name="inbox" class="size-4" /> Maombi yanayosubiri: {{ $pendingCount }}</a>
        @endif
        <a href="{{ route('admin.events.participants.create', $event) }}" class="btn-primary"><x-icon name="plus" class="size-4" /> Ongeza Mchangiaji</a>
        <a href="{{ route('admin.events.participants.import', $event) }}" class="btn-secondary"><x-icon name="file-spreadsheet" class="size-4" /> Pakia Excel/CSV</a>
        <a href="{{ route('admin.events.expenses.index', $event) }}" class="btn-secondary"><x-icon name="receipt" class="size-4" /> Matumizi</a>
        @if ($event->is_published)
            <a href="{{ route('events.show', $event) }}" target="_blank" rel="noopener" class="btn-secondary"><x-icon name="eye" class="size-4" /> Ukurasa wa Umma</a>
        @endif
    </div>

    <x-event-stats :event="$event" :totals="$totals" />

    <section class="card mt-6">
        <h2 class="heading-serif border-b border-stone-200 px-5 py-4 text-xl">Malipo ya karibuni</h2>
        <ul class="divide-y divide-stone-100">
            @forelse ($recentPayments as $payment)
                <li>
                    <a href="{{ route('admin.participants.payments.index', $payment->participant) }}" class="flex items-center justify-between gap-3 px-5 py-3 text-sm hover:bg-ivory">
                        <div class="min-w-0">
                            <p class="truncate font-medium">{{ $payment->participant->member->full_name }}</p>
                            <p class="text-xs text-stone-500">{{ $payment->payment_method->label() }} · {{ $payment->payment_date->format('d/m/Y') }}</p>
                        </div>
                        <span @class(['font-semibold whitespace-nowrap tabular-nums', 'text-stone-400 line-through' => $payment->isReversed()])>{{ Money::tzs($payment->amount) }}</span>
                    </a>
                </li>
            @empty
                <li class="px-5 py-6 text-center text-sm text-stone-500">Hakuna malipo bado.</li>
            @endforelse
        </ul>
    </section>
</x-layouts.admin>
