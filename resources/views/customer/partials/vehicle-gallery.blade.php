@php($photos = collect([$vehicle->photoUrl()])->merge($vehicle->images->map->url())->filter()->values())
@if ($photos->isEmpty())
    <div class="h-72 overflow-hidden rounded-2xl border border-[#dedfd7] lg:h-96">@include('customer.partials.vehicle-photo', ['vehicle' => $vehicle])</div>
@else
    <div x-data="{ photos: {{ Js::from($photos) }}, i: 0, open: false, go(step) { this.i = (this.i + step + this.photos.length) % this.photos.length } }"
         @keydown.escape.window="open = false" @keydown.arrow-left.window="go(-1)" @keydown.arrow-right.window="go(1)">
        <button type="button" @click="open = true" class="block h-72 w-full overflow-hidden rounded-2xl border border-[#dedfd7] lg:h-96" aria-label="Perbesar foto">
            <img src="{{ $photos->first() }}" :src="photos[i]" alt="Foto {{ $vehicle->name }}" class="h-full w-full object-cover">
        </button>
        @if ($photos->count() > 1)
            <div class="mt-3 flex gap-2 overflow-x-auto">
                @foreach ($photos as $photo)
                    <button type="button" @click="i = {{ $loop->index }}" class="h-16 w-24 shrink-0 overflow-hidden rounded-lg border-2" :style="i === {{ $loop->index }} ? 'border-color:#1257E3' : 'border-color:transparent'">
                        <img src="{{ $photo }}" alt="Foto {{ $loop->iteration }}" class="h-full w-full object-cover" loading="lazy">
                    </button>
                @endforeach
            </div>
        @endif
        <div x-show="open" x-cloak class="fixed inset-0 flex items-center justify-center gap-3 p-4" style="z-index:50;background:rgba(0,0,0,.9)" @click.self="open = false">
            <button type="button" @click="go(-1)" class="text-4xl text-white" aria-label="Sebelumnya">‹</button>
            <img :src="photos[i]" alt="Foto diperbesar" style="max-height:85vh;max-width:75vw">
            <button type="button" @click="go(1)" class="text-4xl text-white" aria-label="Berikutnya">›</button>
            <button type="button" @click="open = false" class="absolute right-4 top-4 text-white">Tutup ✕</button>
        </div>
    </div>
@endif
