@props(['name'])

<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'icon']) }}>
    @switch($name)
        @case('user')
            <circle cx="12" cy="7.5" r="4"/>
            <path d="M4 20.5v-.8A6.2 6.2 0 0 1 10.2 13.5h3.6A6.2 6.2 0 0 1 20 19.7v.8a.5.5 0 0 1-.5.5h-15a.5.5 0 0 1-.5-.5Z"/>
            @break
        @case('phone')
            <path d="M21.5 16.6v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 1.6 3.9 2 2 0 0 1 3.6 1.7h3a2 2 0 0 1 2 1.7c.1.9.4 1.9.7 2.8a2 2 0 0 1-.5 2.1L7.6 9.6a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.9.6 2.8.7a2 2 0 0 1 1.7 2Z"/>
            @break
        @case('mail')
            <rect x="2.5" y="4.5" width="19" height="15" rx="2"/>
            <path d="m3 6 9 7 9-7"/>
            @break
        @case('lock')
            <rect x="4.5" y="10.5" width="15" height="11" rx="2"/>
            <path d="M8 10.5V7a4 4 0 0 1 8 0v3.5"/>
            <circle cx="12" cy="15.3" r="1.2" fill="currentColor"/>
            <path d="M12 16.5v2"/>
            @break
        @case('eye')
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
            <circle cx="12" cy="12" r="3"/>
            @break
        @case('eye-off')
            <path d="M9.9 9.9a3 3 0 1 0 4.2 4.2"/>
            <path d="M10.7 5.1A10.4 10.4 0 0 1 12 5c6.5 0 10 7 10 7a13.2 13.2 0 0 1-1.7 2.7"/>
            <path d="M6.6 6.6A13.5 13.5 0 0 0 2 12s3.5 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/>
            <path d="m2 2 20 20"/>
            @break
        @case('chevron-down')
            <path d="m6 9 6 6 6-6"/>
            @break
        @case('user-plus')
            <circle cx="9" cy="7" r="4.2" fill="currentColor" stroke="none"/>
            <path d="M1.5 21v-.6A6.4 6.4 0 0 1 7.9 14h2.2a6.4 6.4 0 0 1 6.4 6.4v.6Z" fill="currentColor" stroke="none"/>
            <path d="M19.5 8v6M16.5 11h6" stroke-width="2.6"/>
            @break
        @case('log-in')
            <path d="M14 3h4.5A2.5 2.5 0 0 1 21 5.5v13a2.5 2.5 0 0 1-2.5 2.5H14" stroke-width="2.6"/>
            <path d="m9.5 16.5 4.5-4.5-4.5-4.5M14 12H2.5" stroke-width="2.6"/>
            @break
        @case('rupee')
            <path d="M6 4h12M6 9h12M9 4c3.5 0 6 1.6 6 4.5S12.5 13 9 13H7l8 7"/>
            @break
        @case('hash')
            <path d="M4 9h16M4 15h16M10 3 8 21M16 3l-2 18"/>
            @break
        @case('at')
            <circle cx="12" cy="12" r="4"/>
            <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.9 7.9"/>
            @break
        @case('gift')
            <rect x="3" y="8" width="18" height="4" rx="1"/>
            <path d="M5 12v8.5h14V12M12 8v12.5M12 8C10.5 4 7 4 7 6s2.5 2 5 2Zm0 0c1.5-4 5-4 5-2s-2.5 2-5 2Z"/>
            @break
        @case('play')
            <path d="M8 5.5v13a1 1 0 0 0 1.5.9l10.4-6.5a1 1 0 0 0 0-1.8L9.5 4.6A1 1 0 0 0 8 5.5Z" fill="currentColor" stroke="none"/>
            @break
        @case('qr')
            <rect x="3" y="3" width="7" height="7" rx="1"/>
            <rect x="14" y="3" width="7" height="7" rx="1"/>
            <rect x="3" y="14" width="7" height="7" rx="1"/>
            <path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>
            @break
        @case('bank')
            <path d="M3 10h18L12 4 3 10ZM5 10v8M9.5 10v8M14.5 10v8M19 10v8M3 20h18"/>
            @break
    @endswitch
</svg>
