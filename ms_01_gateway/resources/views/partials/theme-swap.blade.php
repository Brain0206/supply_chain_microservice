{{-- Checked means dark; the layout script keeps the box and localStorage in step. --}}
<label class="swap swap-rotate btn btn-ghost btn-circle">
    <input type="checkbox" class="theme-controller" value="dark" data-theme-toggle aria-label="Mode gelap">
    <svg class="swap-off size-6 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" aria-hidden="true">
        <circle cx="12" cy="12" r="4" />
        <path d="M12 2v2m0 16v2M4.9 4.9l1.4 1.4m11.4 11.4 1.4 1.4M2 12h2m16 0h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4" />
    </svg>
    <svg class="swap-on size-6 fill-none stroke-current" viewBox="0 0 24 24" stroke-width="2" stroke-linejoin="round" aria-hidden="true">
        <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8Z" />
    </svg>
</label>
