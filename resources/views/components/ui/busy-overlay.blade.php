{{-- Covers the page while a posted form waits for the server (resources/js/form-busy.js shows it after a
     short delay). The bee sits in a chip with a spinning ring around it; with reduced motion the ring
     stands still. The status text lives outside the overlay, so screen readers hear it when it is set. It is a plain
     aria-live region, not role="status", which is kept for the status messages (x-ui.message). --}}
<div
    data-busy-overlay
    hidden
    {{ $attributes->class('fixed inset-0 z-50 grid place-items-center bg-canvas/60 backdrop-blur-sm') }}
>
    <span class="relative grid size-16 place-items-center rounded-full bg-bar text-ink shadow-sm">
        <span class="absolute -inset-1.5 rounded-full border-4 border-ink/15 border-t-ink motion-safe:animate-spin" aria-hidden="true"></span>
        <x-logo-mark class="size-10" />
    </span>
</div>
<span aria-live="polite" aria-atomic="true" class="sr-only" data-busy-status data-text="{{ __('layout.saving') }}"></span>
