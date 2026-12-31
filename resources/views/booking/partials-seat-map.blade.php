@php
    $template = $vehicle->seatLayoutTemplate;
    $seats = $template?->seats ?? collect();
    $definition = $template?->layout_definition ?? [];
    $perRow = max(1, (int) ($seats->max('column') ?: ($definition['columns'] ?? 4)));
    // Denah lama tanpa "config" dibagi dua sisi oleh lorong.
    $groups = array_map('intval', explode('-', $definition['config'] ?? (intdiv($perRow, 2) ?: 1).'-'.($perRow - (intdiv($perRow, 2) ?: 1))));
    $aisleAfter = [];
    $sum = 0;
    foreach (array_slice($groups, 0, -1) as $group) {
        $aisleAfter[] = $sum += $group;
    }
    $columns = [];
    for ($c = 1; $c <= $perRow; $c++) {
        $columns[] = '2.75rem';
        if (in_array($c, $aisleAfter, true)) {
            $columns[] = '1.5rem';
        }
    }
@endphp
<div class="overflow-x-auto">
    <div class="mx-auto w-max border border-[#7C8799] bg-[#f9f8f3] p-4" style="border-radius:3rem 3rem 1rem 1rem">
        <p class="mb-3 text-center text-xs font-medium text-[#5A6475]">BAGIAN DEPAN</p>
        <div class="mb-4 flex justify-between gap-6 text-xs">
            <span class="rounded border border-dashed border-[#7C8799] px-3 py-2">Pintu</span>
            <span class="rounded-full border-2 border-[#7C8799] px-3 py-2">◎ Sopir</span>
        </div>
        <div class="space-y-2">
            @foreach ($seats->groupBy('row')->sortKeys() as $rowSeats)
                <div class="grid gap-1" style="grid-template-columns:{{ implode(' ', $columns) }}">
                    @foreach ($rowSeats->sortBy('column') as $seat)
                        @php
                            $line = $seat->column + count(array_filter($aisleAfter, fn ($after) => $after < $seat->column));
                            $state = ! $seat->active ? 'Tidak tersedia' : (in_array($seat->id, $bookedSeatIds, true) ? 'Sudah dipesan' : (in_array($seat->id, $takenSeatIds, true) ? 'Sedang ditahan' : null));
                            $color = ['Tidak tersedia' => '#fff;opacity:.35', 'Sudah dipesan' => '#aab1bf', 'Sedang ditahan' => '#f6d58e'][$state] ?? null;
                        @endphp
                        <label class="seat-option" style="grid-column:{{ $line }};grid-row:1;border-radius:.9rem .9rem .35rem .35rem;border-bottom-width:6px;{{ $color ? 'background:'.$color.';cursor:not-allowed' : '' }}" title="{{ $state && $state !== 'Tidak tersedia' ? 'Kursi sudah terisi - ' : '' }}Kursi {{ $seat->seat_code }}{{ $state ? ': '.$state : '' }}">
                            <input type="checkbox" name="seat_ids[]" value="{{ $seat->id }}" data-code="{{ $seat->seat_code }}" aria-label="Kursi {{ $seat->seat_code }} {{ $state }}" @disabled($state) @checked(! $state && in_array((string) $seat->id, array_map('strval', old('seat_ids', [])), true))>
                            <span>{{ $seat->seat_code }}</span>
                        </label>
                    @endforeach
                </div>
            @endforeach
        </div>
        @if ($definition['toilet'] ?? false)<p class="mt-4 rounded border border-[#7C8799] py-2 text-center text-xs">Toilet</p>@endif
        <p class="mt-4 text-center text-xs font-medium text-[#5A6475]">BAGIAN BELAKANG</p>
    </div>
</div>
