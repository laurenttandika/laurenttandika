@props(['event', 'registration' => true, 'contribution' => true])
@php
    $daysLeft = $event->contributionDaysLeft();
    $showRegistration = $registration && $event->self_registration && ($event->registration_deadline || ! $event->isRegistrationOpen());
    $showContribution = $contribution && $daysLeft !== null;
@endphp
@if ($showRegistration || $showContribution)
    <div {{ $attributes->merge(['class' => 'flex flex-wrap gap-2 text-xs']) }}>
        @if ($showContribution)
            <span @class([
                'inline-flex items-center gap-1 rounded-full px-2.5 py-1 font-medium ring-1 ring-inset',
                'bg-red-50 text-red-800 ring-red-200' => $daysLeft < 0,
                'bg-amber-50 text-amber-800 ring-amber-200' => $daysLeft >= 0 && $daysLeft <= 7,
                'bg-stone-50 text-stone-700 ring-stone-200' => $daysLeft > 7,
            ])>
                <x-icon name="clock" class="size-3.5" />
                @if ($daysLeft < 0)
                    Mwisho wa michango ulikuwa {{ $event->contribution_deadline->translatedFormat('j M Y') }}
                @elseif ($daysLeft === 0)
                    Leo ni mwisho wa michango
                @else
                    Mwisho wa michango: {{ $event->contribution_deadline->translatedFormat('j M Y') }} · siku {{ $daysLeft }}
                @endif
            </span>
        @endif
        @if ($showRegistration)
            <span @class([
                'inline-flex items-center gap-1 rounded-full px-2.5 py-1 font-medium ring-1 ring-inset',
                'bg-stone-100 text-stone-600 ring-stone-200' => ! $event->isRegistrationOpen(),
                'bg-emerald-50 text-emerald-800 ring-emerald-200' => $event->isRegistrationOpen(),
            ])>
                <x-icon name="user-plus" class="size-3.5" />
                @if (! $event->isRegistrationOpen())
                    Usajili umefungwa
                @else
                    Usajili hadi {{ $event->registration_deadline->translatedFormat('j M Y') }}
                @endif
            </span>
        @endif
    </div>
@endif
