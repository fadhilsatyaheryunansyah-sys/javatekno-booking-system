@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium text-[#1257E3] bg-[#DCEBFD]'
            : 'inline-flex min-h-11 items-center rounded-full px-4 text-sm font-medium text-[#5A6475] hover:text-[#0B1220] hover:bg-[#EEF2F8] transition';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
