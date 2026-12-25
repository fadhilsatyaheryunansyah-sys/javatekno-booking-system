@props(['value'])

<label {{ $attributes->merge(['class' => 'block text-sm font-medium text-[#0B1220]']) }}>
    {{ $value ?? $slot }}
</label>
