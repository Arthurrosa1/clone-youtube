<button {{ $attributes->class(['theme-toggle']) }} type="button" aria-label="Ativar tema escuro"
    title="Ativar tema escuro" aria-pressed="false">
    <svg class="theme-icon moon-icon" viewBox="0 0 24 24" aria-hidden="true">
        <path d="M20.2 15.1A8.4 8.4 0 0 1 8.9 3.8 8.5 8.5 0 1 0 20.2 15.1Z"></path>
    </svg>
    <svg class="theme-icon sun-icon" viewBox="0 0 24 24" aria-hidden="true">
        <circle cx="12" cy="12" r="4"></circle>
        <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"></path>
    </svg>
</button>
