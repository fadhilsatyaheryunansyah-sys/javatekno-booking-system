@if ($vehicle->photoUrl())
    <img src="{{ $vehicle->photoUrl() }}" alt="Foto {{ $vehicle->name }}" class="h-full w-full object-cover" loading="lazy">
@else
    <div class="grid h-full w-full place-items-center bg-[#EEF2F8] text-[#7C8799]" role="img" aria-label="Foto belum tersedia">
        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 17h14M7 17l-1 3m11-3 1 3M6 14V8a6 6 0 0 1 12 0v6H6Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
    </div>
@endif
