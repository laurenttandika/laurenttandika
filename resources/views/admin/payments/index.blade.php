@php use App\Support\Money; @endphp
<x-layouts.admin title="Malipo">
    @include('admin.participants._header')

    <div class="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
        @if ($summary->hasObligation())
            <x-stat-card :label="$event->contribution_mode->expectedLabel()" :value="Money::tzs($summary->expectedAmount)" icon="clipboard-list" tone="neutral" />
        @endif
        <x-stat-card label="Kilicholipwa" :value="Money::tzs($summary->paidAmount)" icon="banknote" tone="success" />
        @if ($summary->hasObligation())
            <x-stat-card :label="$summary->credit() > 0 ? 'Ziada' : 'Salio'" :value="Money::tzs($summary->credit() > 0 ? $summary->credit() : $summary->balance())" icon="wallet" />
            <div class="card flex items-center justify-center p-4"><x-status-badge :status="$summary->status()" /></div>
        @endif
    </div>
    <div class="grid gap-6 lg:grid-cols-5">
        <section class="card p-5 sm:p-6 lg:col-span-2">
            <h2 class="heading-serif text-xl">Rekodi Mchango</h2>

            @cannot('recordPayment', $participant)
                <p class="mt-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    Michango inarekodiwa kwa washiriki walioidhinishwa tu.
                    <a href="{{ route('admin.participants.show', $participant) }}" class="font-semibold underline">Idhinisha kwanza</a>
                </p>
            @else
            <form method="POST" action="{{ route('admin.participants.payments.store', $participant) }}" class="mt-5 space-y-4"
                  x-data="submitOnce()" @submit="submit" novalidate>
                @csrf
                @include('admin.payments._fields', ['bag' => 'default', 'prefix' => '', 'target' => null, 'defaults' => ['amount' => $summary->balance() ?: null]])
                <button type="submit" class="btn-primary w-full" :disabled="submitting">
                    <x-icon name="plus" class="size-4" />
                    <span x-text="submitting ? 'Inarekodi...' : 'Rekodi Mchango'">Rekodi Mchango</span>
                </button>
            </form>
            @endcannot
        </section>

        <section class="card lg:col-span-3">
            <h2 class="heading-serif border-b border-stone-200 px-5 py-4 text-xl">Malipo Yote</h2>
            @include('admin.payments._list', ['payments' => $participant->payments, 'actions' => true])
        </section>
    </div>
</x-layouts.admin>
