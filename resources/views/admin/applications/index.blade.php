@php use App\Enums\MembershipStatus; @endphp
<x-layouts.admin title="Maombi ya Kujiunga">
    <x-page-heading title="Maombi ya Kujiunga" subtitle="Idhinisha au kataa maombi ya kujiunga na matukio." />

    <form method="GET" class="mb-4 flex flex-col gap-2 sm:flex-row">
        <label for="tukio" class="sr-only">Tukio</label>
        <select id="tukio" name="tukio" class="form-input sm:max-w-xs" onchange="this.form.submit()">
            <option value="">Matukio yote</option>
            @foreach ($events as $option)
                <option value="{{ $option->slug }}" @selected($event?->is($option))>{{ $option->name }}</option>
            @endforeach
        </select>
        <input type="hidden" name="hali" value="{{ $status->value }}">
        <noscript><button type="submit" class="btn-secondary">Chuja</button></noscript>
    </form>

    <nav class="-mx-4 mb-6 flex gap-1 overflow-x-auto border-b border-stone-200 px-4 sm:mx-0 sm:px-0" aria-label="Hali ya maombi">
        @foreach (MembershipStatus::cases() as $case)
            @php($active = $status === $case)
            <a href="{{ route('admin.applications.index', array_filter(['hali' => $case->value, 'tukio' => $event?->slug])) }}"
               @class(['-mb-px inline-flex shrink-0 items-center gap-1.5 border-b-2 px-3 py-2.5 text-sm font-medium whitespace-nowrap', 'border-burgundy-700 text-burgundy-800' => $active, 'border-transparent text-stone-500 hover:text-burgundy-700' => ! $active])
               @if ($active) aria-current="page" @endif>
                {{ $case === MembershipStatus::Approved ? 'Walioidhinishwa' : ($case === MembershipStatus::Rejected ? 'Yaliyokataliwa' : 'Yanayosubiri') }}
                <span class="rounded-full bg-stone-100 px-2 py-0.5 text-xs text-stone-600">{{ number_format($counts[$case->value] ?? 0) }}</span>
            </a>
        @endforeach
    </nav>

    @if ($applications->isEmpty())
        <div class="card p-8 text-center text-stone-500">
            {{ $status === MembershipStatus::Pending ? 'Hakuna maombi yanayosubiri.' : 'Hakuna maombi.' }}
        </div>
    @else
        <div class="space-y-4">
            @foreach ($applications as $application)
                <article class="card p-5 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('admin.participants.show', $application) }}" class="text-lg font-semibold hover:text-burgundy-700 hover:underline">{{ $application->member->full_name }}</a>
                            <p class="text-sm text-stone-600">{{ $application->event->name }}</p>
                        </div>
                        <x-status-badge :status="$application->status" />
                    </div>

                    <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-3">
                        <div><dt class="text-xs text-stone-500">Simu</dt><dd class="font-medium">{{ $application->member->displayPhoneNumber() ?: '—' }}</dd></div>
                        <div><dt class="text-xs text-stone-500">Ameomba</dt><dd class="font-medium">{{ $application->registered_at->format('d/m/Y H:i') }}</dd></div>
                        <div><dt class="text-xs text-stone-500">Namba ya usajili</dt><dd class="font-mono">{{ $application->registration_reference }}</dd></div>
                        @if ($application->expected_amount !== null && $application->event->contribution_mode === \App\Enums\ContributionMode::Pledge)
                            <div><dt class="text-xs text-stone-500">Ahadi</dt><dd class="font-medium">{{ \App\Support\Money::tzs($application->expected_amount) }}</dd></div>
                        @endif
                        @if ($application->reviewer)
                            <div><dt class="text-xs text-stone-500">Ameshughulikiwa na</dt><dd class="font-medium">{{ $application->reviewer->name }} · {{ $application->reviewed_at?->format('d/m/Y') }}</dd></div>
                        @endif
                        @if ($application->rejection_reason)
                            <div class="sm:col-span-3"><dt class="text-xs text-stone-500">Sababu ya kukataliwa</dt><dd>{{ $application->rejection_reason }}</dd></div>
                        @endif
                    </dl>

                    @if ($application->event->requiresDocuments())
                        <div class="mt-4 flex flex-wrap gap-2">
                            @foreach ($application->event->requiredDocumentTypes() as $type)
                                @if ($application->document($type))
                                    <a href="{{ route('admin.participants.document', [$application, 'aina' => $type->value]) }}" target="_blank" rel="noopener" class="btn-secondary btn-sm">
                                        <x-icon name="eye" class="size-4" /> {{ $application->event->documentLabel($type) }}
                                    </a>
                                @else
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-gold-50 px-3 py-1 text-xs font-semibold text-gold-700">
                                        <x-icon name="triangle-alert" class="size-3.5" /> {{ $application->event->documentLabel($type) }}: haijapakiwa
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @unless ($application->isApproved())
                        <div class="mt-5 flex flex-col gap-3 border-t border-stone-100 pt-4 sm:flex-row sm:items-start" x-data="{ rejecting: false }">
                            <form method="POST" action="{{ route('admin.applications.approve', $application) }}" x-data="submitOnce()" @submit="submit" x-show="! rejecting">
                                @csrf
                                <button type="submit" class="btn-primary w-full sm:w-auto" :disabled="submitting"><x-icon name="check" class="size-4" /> Idhinisha</button>
                            </form>
                            @if ($application->isPending())
                                <button type="button" class="btn-secondary" x-show="! rejecting" @click="rejecting = true"><x-icon name="x" class="size-4" /> Kataa</button>
                                <form method="POST" action="{{ route('admin.applications.reject', $application) }}" class="w-full space-y-2" x-show="rejecting" x-cloak x-data="submitOnce()" @submit="submit">
                                    @csrf
                                    <label for="reason-{{ $application->id }}" class="form-label">Sababu ya kukataa</label>
                                    <textarea id="reason-{{ $application->id }}" name="rejection_reason" rows="2" maxlength="500" required class="form-input" placeholder="mf. Nafasi zimejaa"></textarea>
                                    <div class="flex gap-2">
                                        <button type="submit" class="btn-primary bg-red-700 hover:bg-red-800" :disabled="submitting">Kataa Maombi</button>
                                        <button type="button" class="btn-secondary" @click="rejecting = false">Ghairi</button>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endunless
                </article>
            @endforeach
        </div>

        <div class="mt-6">{{ $applications->links() }}</div>
    @endif
</x-layouts.admin>
