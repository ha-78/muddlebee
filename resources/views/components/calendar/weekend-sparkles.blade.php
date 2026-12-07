{{-- Three small sparkles on the top-left corner of a weekend date box (x-calendar.day). Decorative only.
     The fill is the box's accent (the box sets the calendar's data-color); the outline is the page's own
     background (page-canvas in app.css), so where the sparkles sit on the box's ring the line looks cut. --}}
<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 30 28"
    aria-hidden="true"
    data-weekend
    {{ $attributes->class('pointer-events-none absolute z-20') }}
>
    <g class="fill-accent stroke-page-canvas" stroke-width="2.2" stroke-linejoin="round" paint-order="stroke">
        <path d="M12 8 C12.8 13.5 14.5 15.2 20 16 C14.5 16.8 12.8 18.5 12 24 C11.2 18.5 9.5 16.8 4 16 C9.5 15.2 11.2 13.5 12 8 Z" />
        <path d="M6 1 C6.3 3.4 6.8 3.9 9 4.2 C6.8 4.5 6.3 5 6 7.4 C5.7 5 5.2 4.5 3 4.2 C5.2 3.9 5.7 3.4 6 1 Z" />
        <path d="M22 3 C22.4 6 23 6.6 26 7 C23 7.4 22.4 8 22 11 C21.6 8 21 7.4 18 7 C21 6.6 21.6 6 22 3 Z" />
    </g>
</svg>
