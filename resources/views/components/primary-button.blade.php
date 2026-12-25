<button {{ $attributes->merge(['type' => 'submit', 'class' => 'primary-button']) }}>
    <span class="submit-label">{{ $slot }}</span>
    <span class="loading-label" aria-live="polite">Memproses...</span>
</button>
