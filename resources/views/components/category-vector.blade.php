@props(['type' => 'untukmu'])

{{-- Multi-color flat vector SVG illustration (no thin black strokes, layered solid shapes, playful tilt) --}}
<svg width="68" height="68" viewBox="0 0 68 68" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
    @switch($type)
        @case('untukmu')
            <g transform="rotate(-4 34 34)">
                <path d="M8 34C14 21 24 16 34 16C44 16 54 21 60 34C54 47 44 52 34 52C24 52 14 47 8 34Z" fill="#8B5CF6"/>
                <path d="M13 34C18 24 26 20 34 20C42 20 50 24 55 34C50 44 42 48 34 48C26 48 18 44 13 34Z" fill="#A78BFA"/>
                <circle cx="34" cy="34" r="10.5" fill="#FFFFFF"/>
                <circle cx="34" cy="34" r="5" fill="#2D6A4F"/>
                <circle cx="46" cy="21" r="4.5" fill="#DC3545"/>
            </g>
            @break

        @case('pria')
            <g transform="rotate(-6 34 34)">
                <path d="M22 14L11 21L16 31L22 28V54H46V28L52 31L57 21L46 14L40 18H28L22 14Z" fill="#2D6A4F"/>
                <path d="M28 14L34 22L40 14H28Z" fill="#198754"/>
                <path d="M24 13L34 21L44 13L40 11L34 16L28 11L24 13Z" fill="#DC3545"/>
                <rect x="27" y="30" width="9" height="10" rx="2" fill="#198754"/>
            </g>
            @break

        @case('wanita')
            <g transform="rotate(6 34 34)">
                <path d="M26 14L20 20L24 29L15 52H53L44 29L48 20L42 14L34 19L26 14Z" fill="#2563EB"/>
                <path d="M24 29H44L53 52H15L24 29Z" fill="#38BDF8"/>
                <rect x="23" y="28" width="22" height="4.5" rx="2" fill="#DC3545"/>
                <path d="M27 14L34 20L41 14L38 12L34 16L30 12L27 14Z" fill="#FFC107"/>
            </g>
            @break

        @case('sepatu')
            <g transform="rotate(-5 34 34)">
                <path d="M12 41C12 37 15 34 19 34H24L31 23L42 25L45 33H53C56.5 33 59 35.8 59 39.5V43H12V41Z" fill="#2563EB"/>
                <path d="M11 43H60V48C60 49.5 58.8 51 57 51H14C12.2 51 11 49.5 11 48V43Z" fill="#FFFFFF"/>
                <path d="M11 46H60V49C60 50.2 58.8 51 57 51H14C12.2 51 11 50.2 11 49V46Z" fill="#2D6A4F"/>
                <path d="M29 29L35 31L33 36L27 34L29 29Z" fill="#FFC107"/>
                <circle cx="48" cy="39" r="3" fill="#38BDF8"/>
            </g>
            @break

        @case('tas')
            <g transform="rotate(5 34 34)">
                <path d="M24 22C24 16.5 28.5 12 34 12C39.5 12 44 16.5 44 22V26H40V22C40 18.7 37.3 16 34 16C30.7 16 28 18.7 28 22V26H24V22Z" fill="#2D6A4F"/>
                <rect x="14" y="23" width="40" height="31" rx="6" fill="#DC3545"/>
                <path d="M14 29C14 25.7 16.7 23 20 23H48C51.3 23 54 25.7 54 29V35L34 40L14 35V29Z" fill="#EF4444"/>
                <rect x="30" y="34" width="8" height="7" rx="2" fill="#FFC107"/>
            </g>
            @break

        @case('elektronik')
            <g transform="rotate(-4 34 34)">
                <rect x="11" y="16" width="46" height="31" rx="5" fill="#2563EB"/>
                <rect x="15" y="20" width="38" height="23" rx="3" fill="#38BDF8"/>
                <path d="M26 47H42L45 53H23L26 47Z" fill="#1F2937"/>
                <circle cx="21" cy="26" r="3.5" fill="#DC3545"/>
                <rect x="27" y="25" width="18" height="4" rx="2" fill="#FFFFFF"/>
            </g>
            @break

        @case('hobi')
            <g transform="rotate(7 34 34)">
                <rect x="13" y="15" width="26" height="36" rx="5" fill="#2563EB"/>
                <rect x="17" y="19" width="18" height="17" rx="3" fill="#38BDF8"/>
                <circle cx="26" cy="27" r="5" fill="#FFC107"/>
                <circle cx="46" cy="24" r="7.5" fill="#8B5CF6"/>
                <rect x="39" y="33" width="14" height="16" rx="5" fill="#DC3545"/>
                <circle cx="43.5" cy="23.5" r="1.5" fill="#FFFFFF"/>
                <circle cx="48.5" cy="23.5" r="1.5" fill="#FFFFFF"/>
            </g>
            @break

        @case('buku')
            <g transform="rotate(-5 34 34)">
                <path d="M16 14V52H52L16 14Z" fill="#198754"/>
                <path d="M23 30V45H38L23 30Z" fill="#EFF6F1"/>
                <g transform="rotate(32 45 32)">
                    <rect x="41" y="13" width="8" height="32" rx="2" fill="#38BDF8"/>
                    <rect x="41" y="13" width="8" height="6" rx="2" fill="#DC3545"/>
                    <path d="M41 45L45 52L49 45H41Z" fill="#FFC107"/>
                </g>
            </g>
            @break

        @case('rumah')
            <g transform="rotate(5 34 34)">
                <path d="M25 26H43L47 52H21L25 26Z" fill="#198754"/>
                <rect x="23" y="33" width="22" height="12" rx="2" fill="#38BDF8"/>
                <rect x="29" y="18" width="10" height="8" rx="2" fill="#2D6A4F"/>
                <path d="M26 15H42V19H26V15Z" fill="#DC3545"/>
                <circle cx="49" cy="22" r="4" fill="#FFC107"/>
            </g>
            @break

        @default
            {{-- Barang Branded (Diamond) --}}
            <g transform="rotate(-6 34 34)">
                <path d="M21 16H47L57 29L34 54L11 29L21 16Z" fill="#8B5CF6"/>
                <path d="M21 16H47L42 29H26L21 16Z" fill="#C4B5FD"/>
                <path d="M26 29H42L34 54L26 29Z" fill="#A78BFA"/>
                <path d="M11 29H26L34 54L11 29Z" fill="#7C3AED"/>
                <circle cx="48" cy="18" r="3.5" fill="#FFC107"/>
            </g>
    @endswitch
</svg>
