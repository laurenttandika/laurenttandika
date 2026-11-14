<x-layouts.public :title="$event->name" narrow>
    <div class="card p-8 text-center">
        <x-cross class="mx-auto h-10 w-8 text-gold-500" />
        <h1 class="heading-serif mt-4 text-3xl">Usajili Umefungwa</h1>
        <p class="mt-2 text-stone-600">{{ $event->name }}</p>
        <a href="{{ route('events.show', $event) }}" class="btn-secondary mt-6">Angalia michango</a>
    </div>
</x-layouts.public>
