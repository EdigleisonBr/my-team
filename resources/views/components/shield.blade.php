{{-- Escudo do time: imagem enviada ou escudo SVG gerado com as iniciais e as cores (RN-T08) --}}
@if ($imageUrl)
    <img {{ $attributes->merge(['class' => 'shield']) }} src="{{ $imageUrl }}" width="{{ $size }}" height="{{ $size }}"
        alt="Escudo {{ $name }}" @if ($lazy) loading="lazy" @endif style="object-fit: contain">
@else
    <svg {{ $attributes->merge(['class' => 'shield']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 40 46"
        role="img" aria-label="Escudo {{ $name }}">
        <defs>
            <clipPath id="{{ $clipId }}">
                <path d="M20 1 L38 7 V22 C38 34 30 41 20 45 C10 41 2 34 2 22 V7 Z" />
            </clipPath>
        </defs>
        <g clip-path="url(#{{ $clipId }})">
            <rect width="40" height="46" fill="{{ $primary }}" />
            <rect x="0" y="27" width="40" height="5" fill="{{ $secondary }}" />
            <rect x="0" y="32" width="40" height="3" fill="{{ $tertiary }}" />
        </g>
        <path d="M20 1 L38 7 V22 C38 34 30 41 20 45 C10 41 2 34 2 22 V7 Z" fill="none" stroke="rgba(0,0,0,.25)" stroke-width="1.5" />
        <text x="20" y="22" text-anchor="middle" font-family="Public Sans,Arial" font-weight="800"
            font-size="{{ mb_strlen($initials) > 2 ? 11 : 13 }}" fill="{{ $secondary }}">{{ $initials }}</text>
    </svg>
@endif
