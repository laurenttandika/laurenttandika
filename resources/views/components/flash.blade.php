@if (session('success'))
    <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">
        <x-icon name="circle-check" class="mt-0.5 size-5 text-emerald-700" />
        <p>{{ session('success') }}</p>
    </div>
@endif

@if (session('status'))
    <div role="status" class="mb-6 flex items-start gap-3 rounded-xl border border-gold-300 bg-gold-50 px-4 py-3 text-sm text-gold-700">
        <x-icon name="triangle-alert" class="mt-0.5 size-5" />
        <p>{{ session('status') }}</p>
    </div>
@endif

@if ($errors->any())
    <div role="alert" class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
        <div class="flex items-start gap-3">
            <x-icon name="triangle-alert" class="mt-0.5 size-5 text-red-700" />
            <div>
                <p class="font-semibold">Tafadhali rekebisha yafuatayo:</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endif
