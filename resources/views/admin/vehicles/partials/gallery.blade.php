<div class="surface mt-6 rounded-xl p-6">
    <h2 class="text-lg font-bold">Galeri foto tambahan</h2>
    <p class="mt-1 text-sm text-[#66736f]">Depan, samping, belakang, interior, kursi, bagasi. Maksimal 10 foto sekali unggah, 3 MB per foto (JPG, PNG, WebP).</p>
    @error('images')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
    @error('images.*')<p class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
    <form method="post" action="{{ route('admin.vehicles.images.store', $vehicle) }}" enctype="multipart/form-data" class="mt-4 flex flex-wrap items-center gap-3">
        @csrf
        <input type="file" name="images[]" multiple required accept="image/png,image/jpeg,image/webp" class="admin-field">
        <button class="primary-button">Unggah</button>
    </form>
    <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ($vehicle->images as $image)
            <div class="rounded-lg border border-[#dedfd7] p-2">
                <img src="{{ $image->url() }}" alt="Foto galeri {{ $loop->iteration }}" class="h-32 w-full rounded object-cover">
                <div class="mt-2 flex flex-wrap gap-2 text-xs font-bold">
                    @foreach ([['primary', 'PATCH', 'Jadikan utama', null], ['move', 'PATCH', '← Naik', 'up'], ['move', 'PATCH', 'Turun →', 'down'], ['destroy', 'DELETE', 'Hapus', null]] as [$action, $method, $label, $direction])
                        <form method="post" action="{{ route('admin.vehicles.images.'.$action, [$vehicle, $image]) }}">
                            @csrf @method($method)
                            @if ($direction)<input type="hidden" name="direction" value="{{ $direction }}">@endif
                            <button class="underline">{{ $label }}</button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
