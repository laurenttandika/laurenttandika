<x-layouts.admin title="Pakia Washiriki">
    <x-event-tabs :event="$event" />

    <div class="grid gap-6 lg:grid-cols-3">
        <form method="POST" action="{{ route('admin.events.participants.import.store', $event) }}" enctype="multipart/form-data"
              class="card space-y-5 p-6 sm:p-8 lg:col-span-2" x-data="submitOnce()" @submit="submit" novalidate>
            @csrf
            <div>
                <h2 class="heading-serif text-2xl">Pakia washiriki kutoka Excel au CSV</h2>
                <p class="mt-1 text-sm text-stone-600">Watakaopakiwa wataidhinishwa moja kwa moja kwenye <strong>{{ $event->name }}</strong>.</p>
            </div>

            <div x-data="filePicker({{ 5 * 1024 * 1024 }})">
                <label for="file" @class(['flex cursor-pointer flex-col items-center justify-center gap-1.5 rounded-2xl border-2 border-dashed px-4 py-8 text-center transition hover:border-burgundy-400 hover:bg-burgundy-50/50', 'border-red-400 bg-red-50/40' => $errors->has('file'), 'border-stone-300 bg-ivory' => ! $errors->has('file')])>
                    <x-icon name="file-spreadsheet" class="size-8 text-burgundy-600" />
                    <span class="text-sm font-semibold text-burgundy-800" x-text="fileName ?? 'Chagua faili'">Chagua faili</span>
                    <span class="text-xs text-stone-500">.xlsx, .xls au .csv · hadi MB 5</span>
                    <input id="file" name="file" type="file" class="sr-only" accept=".xlsx,.xls,.csv" required @change="pick">
                </label>
                <x-field-error name="file" />
            </div>

            <button type="submit" class="btn-primary" :disabled="submitting"><x-icon name="upload" class="size-4" /> Pakia</button>

            @if (session('skippedRows'))
                <div class="rounded-xl border border-gold-300 bg-gold-50 px-4 py-3 text-sm text-gold-700">
                    <p class="font-semibold">Safu zilizorukwa ({{ count(session('skippedRows')) }}):</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach (array_slice(session('skippedRows'), 0, 50, true) as $row => $reason)
                            <li>Safu {{ $row }}: {{ $reason }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </form>

        <aside class="card h-fit space-y-3 p-6 text-sm text-stone-700">
            <h3 class="font-semibold text-burgundy-800">Muundo wa faili</h3>
            <p>Safu ya kwanza iwe na vichwa:</p>
            <table class="w-full text-left text-xs">
                <thead><tr class="bg-ivory"><th class="px-2 py-1">Jina</th><th class="px-2 py-1">Simu</th><th class="px-2 py-1">Kiasi <span class="font-normal">(hiari)</span></th></tr></thead>
                <tbody><tr><td class="px-2 py-1">Maria Mushi</td><td class="px-2 py-1">0712345678</td><td class="px-2 py-1">40000</td></tr></tbody>
            </table>
            <ul class="list-disc space-y-1 pl-5">
                <li>Namba ya simu inatumika kutambua akaunti; hakuna atakayerudiwa.</li>
                <li>Akaunti mpya zitapata nenosiri <strong>{{ \App\Models\Member::DEFAULT_PASSWORD }}</strong>.</li>
                <li>Manenosiri ya akaunti zilizopo hayabadilishwi.</li>
                @if ($event->requiresDocuments())
                    <li>Wataombwa kupakia nyaraka zinazohitajika watakapoingia.</li>
                @endif
            </ul>
        </aside>
    </div>
</x-layouts.admin>
