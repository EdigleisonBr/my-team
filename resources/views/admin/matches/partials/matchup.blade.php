{{-- Confronto no admin: o time sempre primeiro e a casinha no mandante ("Nonô FC × Furacão 🏠") --}}
@php
    $isHome = $match->venue === \App\Enums\Venue::Home;
    $home = '<i class="bx bx-home text-primary" aria-hidden="true"></i><span class="visually-hidden">(mandante)</span>';
@endphp
@if ($isHome){!! $home !!} @endif{{ $team->name }} × {{ $match->opponent->name }}@if (! $isHome) {!! $home !!}@endif
