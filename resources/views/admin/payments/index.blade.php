@php use App\Support\Money; @endphp
<x-layouts.admin title="Historia ya Malipo">
    <a href="{{ route('admin.participants.show', $participant) }}" class="mb-4 inline-flex items-center gap-1 text-sm font-medium text-stone-600 hover:text-burgundy-700"><x-icon name="arrow-left" class="size-4" /> {{ $participant->full_name }}</a>

    <x-page-heading title="Historia ya Malipo" subtitle="{{ $participant->full_name }} · {{ $participant->registration_reference }}" />

    <div class="mb-6 grid grid-cols-2 gap-3 xl:grid-cols-4">
        <x-stat-card label="Kinachotakiwa" :value="Money::tzs($summary->requiredAmount)" icon="clipboard-list" tone="neutral" />
        <x-stat-card label="Kilicholipwa" :value="Money::tzs($summary->paidAmount)" icon="banknote" tone="success" />
        <x-stat-card :label="$summary->credit() > 0 ? 'Ziada (Credit)' : 'Salio'" :value="Money::tzs($summary->credit() > 0 ? $summary->credit() : $summary->balance())" icon="wallet" />
        <div class="card flex items-center justify-center p-4"><x-status-badge :status="$summary->status()" class="text-sm" /></div>
    </div>

    <div class="grid gap-6 lg:grid-cols-5">
        <section class="card p-5 sm:p-6 lg:col-span-2">
            <h2 class="heading-serif text-xl">Rekodi Mchango</h2>
            <p class="mt-1 text-sm text-stone-600">Rekodi malipo yaliyopokelewa. Mfumo hauthibitishi malipo moja kwa moja — hakikisha umeyapokea kabla ya kurekodi.</p>

            <form method="POST" action="{{ route('admin.participants.payments.store', $participant) }}" class="mt-5 space-y-4"
                  x-data="submitOnce()" @submit="submit" novalidate>
                @csrf
                @include('admin.payments._fields', ['bag' => 'default', 'prefix' => '', 'target' => null, 'defaults' => ['amount' => $summary->balance() ?: null]])
                <button type="submit" class="btn-primary w-full" :disabled="submitting">
                    <x-icon name="plus" class="size-4" />
                    <span x-text="submitting ? 'Inarekodi...' : 'Rekodi Mchango'">Rekodi Mchango</span>
                </button>
            </form>
        </section>

        <section class="card lg:col-span-3">
            <h2 class="heading-serif border-b border-stone-200 px-5 py-4 text-xl">Malipo Yote</h2>
            @include('admin.payments._list', ['payments' => $participant->payments, 'actions' => true])
        </section>
    </div>
</x-layouts.admin>
