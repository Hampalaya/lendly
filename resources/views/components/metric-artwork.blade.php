@props(['name'])

<svg class="metric-card__artwork" viewBox="0 0 80 72" fill="currentColor" aria-hidden="true" focusable="false">
    @switch($name)
        @case('users')
            <g fill="#83a8ec">
                <circle cx="16" cy="27" r="10"/><circle cx="65" cy="27" r="10"/>
                <path d="M0 61v-6a16 16 0 0 1 32 0v6zm49 0v-6a16 16 0 0 1 32 0v6z"/>
            </g>
            <g fill="#345fae" stroke="white" stroke-width="2.5">
                <circle cx="40" cy="23" r="15"/><path d="M14 74V61a26 24 0 0 1 52 0v13z"/>
            </g>
            @break
        @case('listings')
            <g transform="rotate(-12 42 40)">
                <path fill="#b4a3e8" d="M16 14h25l31 33-21 20L16 33z"/>
                <path fill="#7655b1" stroke="white" stroke-width="2" d="M8 21h28l32 32-24 22L8 39z"/>
                <circle cx="20" cy="32" r="4" fill="white"/>
            </g>
            @break
        @case('keys')
            <path fill="#94cec9" d="M44 28h10v32l-6 8-6-8v-6h4v-5h-4z"/>
            <path fill="#177b78" fill-rule="evenodd" d="M57 7a18 18 0 0 1-2 36L28 70l-11-1 1-12 6-1 1-6 6-1 9-10A18 18 0 0 1 57 7zm4 8a5 5 0 1 0 0 10 5 5 0 0 0 0-10z"/>
            @break
        @case('completed')
            <rect x="18" y="13" width="48" height="60" rx="7" fill="#479971"/>
            <rect x="29" y="7" width="26" height="12" rx="5" fill="#a7d9ba"/>
            <path d="m29 43 9 9 17-19" fill="none" stroke="white" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
            @break
        @case('pending')
            <circle cx="43" cy="42" r="30" fill="#be7b26"/>
            <circle cx="43" cy="42" r="23" fill="#f8da9b"/>
            <path d="M43 28v15l10 6" fill="none" stroke="#985c17" stroke-width="5" stroke-linejoin="round" stroke-linecap="round"/>
            @break
        @case('rating')
            <path d="m43 6 10 21 23 4-17 17 4 24-20-11-21 11 4-24L9 31l24-4z" fill="#e3a735"/>
            <path d="m43 6 10 21 23 4-33 10z" fill="#f8d88c"/>
            @break
        @case('fees')
            <g stroke="white" stroke-width="1.8">
                <path fill="#bb7927" d="M8 44h38v22c0 10-38 10-38 0z"/>
                <ellipse cx="27" cy="44" rx="19" ry="7" fill="#ebbd74"/>
                <path fill="#b37221" d="M35 24h38v39c0 10-38 10-38 0z"/>
                <ellipse cx="54" cy="24" rx="19" ry="7" fill="#ebbd74"/>
                <path d="M36 37c5 8 31 8 36 0m-36 13c5 8 31 8 36 0" fill="none"/>
            </g>
            @break
        @case('disputes')
            <path fill="#edafba" d="M10 13h43a7 7 0 0 1 7 7v23H22L8 54V43a7 7 0 0 1-5-7V20a7 7 0 0 1 7-7z"/>
            <path fill="#b74c66" stroke="white" stroke-width="2" d="M29 27h40a8 8 0 0 1 8 8v21a8 8 0 0 1-7 8v8L55 64H29a8 8 0 0 1-8-8V35a8 8 0 0 1 8-8z"/>
            <path d="M49 36v11" stroke="white" stroke-width="5" stroke-linecap="round"/><circle cx="49" cy="55" r="3" fill="white"/>
            @break
    @endswitch
</svg>
