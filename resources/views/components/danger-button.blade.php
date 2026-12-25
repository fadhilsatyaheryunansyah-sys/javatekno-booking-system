<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex min-h-11 items-center rounded-full px-5 py-3 text-sm font-medium text-white bg-[#C5221F] hover:bg-[#A51A18] transition']) }}>
    {{ $slot }}
</button>
