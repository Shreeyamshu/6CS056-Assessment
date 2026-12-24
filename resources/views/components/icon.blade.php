@props(['name'])
<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($name)
        @case('star') <path fill="currentColor" stroke="none" d="M12 1.8 15.2 8.3 22.5 9.35 17.2 14.45 18.45 21.7 12 18.3 5.55 21.7 6.8 14.45 1.5 9.35 8.8 8.3Z"/> @break
        @case('bookmark') <path d="M6 3h12a1 1 0 0 1 1 1v17l-7-4.5L5 21V4a1 1 0 0 1 1-1Z"/> @break
        @case('search') <circle cx="10.5" cy="10.5" r="7.5"/><path d="m16 16 5 5"/> @break
        @case('shuffle') <path d="M3 6h3c5 0 6 12 12 12h3m-3-3 3 3-3 3M3 18h3q2 0 4-3m4-6q2-3 4-3h3m-3-3 3 3-3 3"/> @break
        @case('play') <path fill="currentColor" stroke="none" d="M5 4q0-2 2-1l14 8q1.5 1 0 2L7 21q-2 1-2-1Z"/> @break
        @case('info') <circle cx="12" cy="12" r="9.5"/><path d="M12 11v5m0-9v.4"/> @break
        @case('prev') <path d="m15 5-7 7 7 7"/> @break
        @case('next') <path d="m9 5 7 7-7 7"/> @break
        @case('close') <path d="m6 6 12 12M6 18 18 6"/> @break
        @case('Feel-good') <circle cx="12" cy="12" r="9.5"/><path d="M8.5 10v.1m7-.1v.1M8 14q4 5 8 0"/> @break
        @case('Thrilling') <path d="M14 2 4 14h7l-1 8L20 10h-7Z"/> @break
        @case('Romantic') <path d="M12 21 3.5 12A5.6 5.6 0 0 1 12 4.9 5.6 5.6 0 0 1 20.5 12Z"/> @break
        @case('Adventurous') <path d="m1 20 8-16 5 10 3-6 6 12zm5-10 3 2 3-2"/> @break
        @case('Thoughtful') <path d="M8 17a7 7 0 1 1 8 0v1H8zm1 4h6m-3-3v-6m-2-2 2 2 2-2"/> @break
        @case('Intense') <path d="M12 22C3 22 2 13 7 8c0 3 1 3 2 4 3-3 4-7 3-10 13 8 10 20 0 20Zm0 0c-4 0-3-5 1-8 3 5 2 8-1 8Z"/> @break
        @case('Epic') <path d="m9 4 2.2 6.5L18 13l-6.8 2.5L9 22l-2.2-6.5L1 13l5.8-2.5ZM19 2v6m-3-3h6m-3 12v4m-2-2h4"/> @break
        @case('menu') <path d="M3 6h18M3 12h18M3 18h18"/> @break
    @endswitch
</svg>
