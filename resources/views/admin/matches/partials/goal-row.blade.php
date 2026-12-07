{{-- Linha da tela de gols com o contador − / + (o valor vai no campo escondido) --}}
@php
    $special = $special ?? false;
    $inputId = 'goal-'.\Illuminate\Support\Str::slug(str_replace(['[', ']'], ' ', $name));
@endphp
<div class="player {{ $value > 0 ? 'has' : '' }} {{ $special ? 'special' : '' }}" data-player data-name="{{ mb_strtolower($label) }}">
    <span class="ini" aria-hidden="true">
        @if (! empty($icon))
            <i class="bx {{ $icon }}"></i>
        @else
            {{ $initials }}
        @endif
    </span>
    <span class="nm">
        {{ $label }}
        @if (! empty($note))
            <small class="text-muted fw-normal">({{ $note }})</small>
        @endif
    </span>
    <input type="hidden" name="{{ $name }}" value="{{ $value }}" id="{{ $inputId }}" data-count>
    <span class="stepper" role="group" aria-label="Gols de {{ $label }}">
        <button type="button" data-step="-1" aria-label="Tirar um gol de {{ $label }}">−</button>
        <span class="n" data-count-label aria-live="polite">{{ $value }}</span>
        <button type="button" data-step="1" aria-label="Somar um gol para {{ $label }}">+</button>
    </span>
</div>
