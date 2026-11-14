@php use App\Support\Money; @endphp
<x-layouts.admin title="Dashibodi">
    <x-page-heading title="Tumsifu Yesu Kristo, {{ auth('admin')->user()->name }}" subtitle="Muhtasari wa usajili na michango ya safari.">
        <x-slot:actions>
            <a href="{{ route('admin.participants.index') }}" class="btn-primary"><x-icon name="users" class="size-4" /> Washiriki</a>
            <a href="{{ route('admin.reports.index') }}" class="btn-secondary"><x-icon name="download" class="size-4" /> Ripoti</a>
        </x-slot:actions>
    </x-page-heading>

    @if (! $hasParticipantPassword)
        <div class="mb-6 flex items-start gap-3 rounded-xl border border-gold-300 bg-gold-50 px-4 py-3 text-sm text-gold-700">
            <x-icon name="triangle-alert" class="mt-0.5 size-5" />
            <p>Nenosiri la usajili wa washiriki bado halijawekwa, hivyo washiriki hawawezi kujisajili.
                @can('manage-settings') <a class="font-semibold underline" href="{{ route('admin.settings.edit') }}">Weka nenosiri sasa</a>. @endcan
            </p>
        </div>
    @endif

    <div class="mb-6 flex flex-wrap items-center gap-2 text-sm">
        <span @class(['inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-semibold ring-1 ring-inset', 'bg-emerald-50 text-emerald-800 ring-emerald-300' => $registrationOpen, 'bg-stone-100 text-stone-700 ring-stone-300' => ! $registrationOpen])>
            <x-icon :name="$registrationOpen ? 'circle-check' : 'lock'" class="size-3.5" />
            {{ $registrationOpen ? 'Usajili uko wazi' : 'Usajili umefungwa' }}
        </span>
    </div>

    <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-stat-card label="Washiriki" :value="number_format($totals->participants)" icon="users" />
        <x-stat-card label="Inayotakiwa" :value="Money::tzs($totals->requiredTotal)" icon="clipboard-list" tone="neutral" />
        <x-stat-card label="Imepokelewa" :value="Money::tzs($totals->receivedTotal)" icon="banknote" tone="gold">
            @if ($totals->creditTotal > 0) Ziada: {{ Money::tzs($totals->creditTotal) }} @endif
        </x-stat-card>
        <x-stat-card label="Salio" :value="Money::tzs($totals->outstandingTotal)" icon="wallet" />
        <x-stat-card label="Wamekamilisha" :value="number_format($totals->completedCount)" icon="circle-check" tone="success" />
        <x-stat-card label="Sehemu" :value="number_format($totals->partialCount)" icon="circle-dot" tone="warning" />
        <x-stat-card label="Bado" :value="number_format($totals->unpaidCount)" icon="circle" tone="neutral" />
        <x-stat-card label="Vitambulisho" :value="number_format($documentCount)" icon="id-card" />
    </div>

    <div class="card mt-4 p-5">
        <div class="flex items-center justify-between text-sm">
            <span class="font-semibold">Maendeleo ya jumla</span>
            <span class="font-semibold text-burgundy-700">{{ $totals->progressPercentage() }}%</span>
        </div>
        <div class="mt-2 h-3 overflow-hidden rounded-full bg-stone-100">
            <div class="h-full rounded-full bg-gradient-to-r from-burgundy-700 to-gold-500" style="width: {{ $totals->progressPercentage() }}%"></div>
        </div>
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="card">
            <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
                <h2 class="heading-serif text-xl">Usajili wa Karibuni</h2>
                <a href="{{ route('admin.participants.index') }}" class="text-sm font-semibold text-burgundy-700 hover:underline">Wote</a>
            </div>
            <ul class="divide-y divide-stone-100">
                @forelse ($recentParticipants as $participant)
                    <li>
                        <a href="{{ route('admin.participants.show', $participant) }}" class="flex items-center justify-between gap-3 px-5 py-3 hover:bg-ivory">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $participant->full_name }}</p>
                                <p class="text-xs text-stone-500">{{ $participant->registration_reference }} · {{ $participant->registered_at->diffForHumans() }}</p>
                            </div>
                            <x-status-badge :status="$participant->contributionSummary()->status()" />
                        </a>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-sm text-stone-500">Bado hakuna usajili.</li>
                @endforelse
            </ul>
        </section>

        <section class="card">
            <div class="flex items-center justify-between border-b border-stone-200 px-5 py-4">
                <h2 class="heading-serif text-xl">Shughuli za Karibuni</h2>
                <a href="{{ route('admin.activity.index') }}" class="text-sm font-semibold text-burgundy-700 hover:underline">Zote</a>
            </div>
            <ul class="divide-y divide-stone-100">
                @forelse ($recentActivity as $log)
                    <li class="px-5 py-3 text-sm">
                        <p class="font-medium">{{ $log->actionLabel() }}</p>
                        <p class="text-xs text-stone-500">{{ $log->admin?->name ?? 'Mshiriki / Mfumo' }} · {{ $log->created_at->diffForHumans() }}</p>
                    </li>
                @empty
                    <li class="px-5 py-6 text-center text-sm text-stone-500">Hakuna shughuli bado.</li>
                @endforelse
            </ul>
        </section>
    </div>
</x-layouts.admin>
