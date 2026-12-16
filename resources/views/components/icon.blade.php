@props(['name'])

<svg {{ $attributes->merge(['viewBox' => '0 0 24 24', 'width' => '24', 'height' => '24', 'fill' => 'none', 'stroke' => 'currentColor', 'stroke-width' => '1.7', 'stroke-linecap' => 'round', 'stroke-linejoin' => 'round', 'aria-hidden' => 'true']) }}>
    @switch($name)

        {{-- Calendar Check --}}
        @case('calendar-check')
            <rect x="3" y="5" width="18" height="16" rx="2"/>
            <path d="M16 3v4M8 3v4M3 11h18"/>
            <path d="m9 16 2 2 4-4"/>
            @break

        @case('box')
            <path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3z"/>
            <path d="m12 12 8-4.5M12 12 4 7.5M12 12v9"/>
            @break

        @case('info')
            <circle cx="12" cy="12" r="10"/>
            <path d="M12 16v-4M12 8h.01"/>
            @break
        {{-- Book Open --}}
        @case('book-open')
            <path d="M12 7v14"/>
            <path d="M3 18V5a2 2 0 0 1 2-2h3a4 4 0 0 1 4 4 4 4 0 0 1 4-4h3a2 2 0 0 1 2 2v13"/>
            <path d="M3 18a2 2 0 0 1 2-2h3a4 4 0 0 1 4 4 4 4 0 0 1 4-4h3a2 2 0 0 1 2 2"/>
            @break    

        @case('bell')
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
            <path d="M10 21h4"/>
            @break

        @case('rotate-cw')
            <path d="M20 7v5h-5"/>
            <path d="M20 12a8 8 0 1 1-2.34-5.66L20 9"/>
            @break

        @case('save')
            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/>
            <path d="M17 21v-8H7v8M7 3v5h8"/>
            @break

        {{-- Syringe --}}
        @case('syringe')
            <path d="m18 2 4 4"/>
            <path d="m17 7 3-3"/>
            <path d="m19 9-9.5 9.5a2.12 2.12 0 0 1-3-3L16 6"/>
            <path d="m8 16 3 3"/>
            <path d="m5 21-2 2"/>
            <path d="m2 19 3 3"/>
            <path d="m14 5 5 5"/>
            @break

        @case('triangle-alert')
            <path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0z"/>
            <path d="M12 9v4M12 17h.01"/>
            @break

        {{-- Clipboard List --}}
        @case('clipboard-list')
            <rect x="4" y="3" width="16" height="18" rx="2"/>
            <path d="M9 3.5h6"/>
            <path d="M8 10h8M8 14h8M8 18h5"/>
            @break

        @case('clock')
            <circle cx="12" cy="12" r="10"/>
            <path d="M12 6v6l4 2"/>
            @break

        @case('arrow-left-right')
            <path d="M17 8H3M7 4 3 8l4 4"/>
            <path d="M7 16h14m-4-4 4 4-4 4"/>
            @break

        {{-- Shield --}}
        @case('shield')
            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
            <path d="m9 12 2 2 4-4"/>
            @break

        {{-- Virus --}}
        @case('virus')
            <circle cx="12" cy="12" r="7"/>
            <path d="M12 5V2M12 22v-3M5 12H2M22 12h-3"/>
            <path d="m7 7-2-2M17 17l2 2M17 7l2-2M7 17l-2 2"/>
            <circle cx="9" cy="10" r="1"/>
            <circle cx="14" cy="9" r="1"/>
            <circle cx="13" cy="14" r="1"/>
            <path d="m8 14 1 1"/>
            @break

        {{-- Lungs --}}
        @case('lungs')
            <path d="M12 4v7"/>
            <path d="M10 11c-1-2-2-4-3-5-1-1-2 0-3 2-2 4-3 8-1 11 2 2 5 1 7-1 1-1 2-3 2-5"/>
            <path d="M14 11c1-2 2-4 3-5 1-1 2 0 3 2 2 4 3 8 1 11-2 2-5 1-7-1-1-1-2-3-2-5"/>
            <path d="M12 11c-2 0-4 1-5 3"/>
            <path d="M12 11c2 0 4 1 5 3"/>
            @break

        {{-- Heart --}}
        @case('heart')
            <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8z"/>
            @break

        @case('map-pin')
            <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/>
            <circle cx="12" cy="10" r="2.5"/>
            @break

        @case('building')
            <rect x="4" y="3" width="16" height="18" rx="2"/>
            <path d="M9 21v-4h6v4M8 7h1M15 7h1M8 11h1M15 11h1"/>
            @break

        @case('map')
            <path d="m3 6 6-3 6 3 6-3v15l-6 3-6-3-6 3z"/>
            <path d="M9 3v15M15 6v15"/>
            @break

        @case('house')
            <path d="m3 10 9-7 9 7"/>
            <path d="M5 9v12h14V9M9 21v-7h6v7"/>
            @break

        @case('plus')
            <path d="M12 5v14M5 12h14"/>
            @break

        @case('search')
            <circle cx="11" cy="11" r="7"/>
            <path d="m20 20-4-4"/>
            @break

        @case('download')
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
            <path d="m7 10 5 5 5-5M12 15V3"/>
            @break

        @case('check')
            <path d="m5 12 4 4L19 6"/>
            @break

        @case('activity')
            <path d="M22 12h-4l-3 9-6-18-3 9H2"/>
            @break

        @case('users')
        @case('users-round')
            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
            <circle cx="9" cy="7" r="4"/>
            <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
            @break

        @case('layout-dashboard')
            <rect x="3" y="3" width="7" height="9" rx="1"/>
            <rect x="14" y="3" width="7" height="5" rx="1"/>
            <rect x="14" y="12" width="7" height="9" rx="1"/>
            <rect x="3" y="16" width="7" height="5" rx="1"/>
            @break

        @case('key-round')
            <circle cx="8" cy="15" r="5"/>
            <path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>
            @break

        {{-- Arrow Left --}}
        @case('arrow-left')
            <path d="M19 12H5M12 19l-7-7 7-7"/>
            @break

        {{-- Arrow Right --}}
        @case('arrow-right')
            <path d="M5 12h14M12 5l7 7-7 7"/>
            @break

        @case('alert-triangle')
            <path d="m10.3 3.9-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3.1l-8-14a2 2 0 0 0-3.4 0z"/>
            <path d="M12 9v4M12 17h.01"/>
            @break

        @case('arrow-up-right')
            <path d="M7 17 17 7M7 7h10v10"/>
            @break

        @case('check-circle')
            <circle cx="12" cy="12" r="10"/>
            <path d="m9 12 2 2 4-4"/>
            @break

        @case('chevron-down')
            <path d="m6 9 6 6 6-6"/>
            @break

        @case('chevron-up')
            <path d="m18 15-6-6-6 6"/>
            @break

        @case('clock-3')
            <circle cx="12" cy="12" r="10"/>
            <path d="M12 6v6l-4 2"/>
            @break

        @case('eye')
            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
            <circle cx="12" cy="12" r="3"/>
            @break

        @case('folder')
        @case('folder-plus')
        @case('folder-tree')
            <path d="M3 7a2 2 0 0 1 2-2h5l2 2h7a2 2 0 0 1 2 2v10H5a2 2 0 0 1-2-2z"/>
            @if ($name === 'folder-plus')
                <path d="M12 10v6m-3-3h6"/>
            @elseif ($name === 'folder-tree')
                <path d="M8 10v6m0-3h5m-5 0H6"/>
            @endif
            @break

        @case('layers')
            <path d="m12 3 9 5-9 5-9-5 9-5z"/>
            <path d="m3 12 9 5 9-5M3 16l9 5 9-5"/>
            @break

        @case('list')
        @case('list-plus')
            <path d="M9 6h12M9 12h12M9 18h6"/>
            <path d="M4 6h.01M4 12h.01M4 18h.01"/>
            @if ($name === 'list-plus')
                <path d="M18 16v6m-3-3h6"/>
            @endif
            @break

        @case('log-out')
            <path d="M10 17l5-5-5-5M15 12H3"/>
            <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
            @break

        @case('mail')
            <rect x="3" y="5" width="18" height="14" rx="2"/>
            <path d="m3 7 9 6 9-6"/>
            @break

        @case('menu')
            <path d="M4 6h16M4 12h16M4 18h16"/>
            @break

        @case('moon')
            <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13z"/>
            @break

        @case('panel-left')
            <rect x="3" y="3" width="18" height="18" rx="2"/>
            <path d="M9 3v18"/>
            @break

        @case('pencil')
            <path d="m16 5 3 3M4 20l4-.8L20 7a2.1 2.1 0 0 0-3-3L5 16l-1 4z"/>
            @break

        @case('printer')
            <path d="M6 9V3h12v6"/>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/>
            <path d="M6 14h12v7H6z"/>
            <path d="M18 12h.01"/>
            @break

        @case('sun')
            <circle cx="12" cy="12" r="4"/>
            <path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
            @break

        @case('trash-2')
            <path d="M3 6h18M8 6V4h8v2m2 0-1 14H7L6 6m4 5v5m4-5v5"/>
            @break

        @case('user-round')
            <circle cx="12" cy="8" r="4"/>
            <path d="M5 21a7 7 0 0 1 14 0"/>
            @break

        @case('x')
            <path d="m18 6-12 12M6 6l12 12"/>
            @break

        @default
            <text x="12" y="17" text-anchor="middle" fill="currentColor" stroke="none" font-size="16" font-family="sans-serif">?</text>

    @endswitch
</svg>