@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block min-h-11 w-full rounded-lg bg-[#DCEBFD] px-4 py-3 text-start text-sm font-medium text-[#1257E3]'
            : 'block min-h-11 w-full rounded-lg px-4 py-3 text-start text-sm font-medium text-[#5A6475] hover:bg-[#EEF2F8] hover:text-[#0B1220] transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
