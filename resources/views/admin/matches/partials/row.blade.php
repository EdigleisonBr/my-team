{{-- Linha de partida do admin: o time sempre à esquerda, placar no centro colorido pelo resultado e a casinha no mandante.
     Parâmetros: $match, $team (o time cliente), $compact (card do Painel: sem ações) e $goalsRoute. --}}
@php
    $compact ??= false;
    $isHome = $match->venue === \App\Enums\Venue::Home;
    $scorers = $match->countsInStats() ? $match->scorersSummary() : '';
    $pending = $compact ? 0 : $match->pendingGoals();
    $home = '<i class="bx bx-home" aria-hidden="true"></i><span class="visually-hidden">(mandante)</span>';
@endphp
<div @class(['mrow', 'compact' => $compact])
    @unless ($compact) data-match-row data-search="{{ $match->opponent->name }} {{ $match->opponent->reference }}" @endunless>
    <div class="when">
        {{-- Ano só aparece quando não é o ano atual --}}
        <b>{{ $match->played_on->translatedFormat(($compact ? 'd/m' : 'D, d/m').($match->played_on->isCurrentYear() ? '' : '/y')) }}</b>
        @if (! $compact && $match->kickoff_at)
            {{ substr($match->kickoff_at, 0, 5) }}
        @endif
    </div>

    <div class="side own">
        <span class="nm">@if ($isHome){!! $home !!} @endif{{ $team->name }}</span>
        <x-shield :team="$team" :size="$compact ? 28 : 36" :lazy="true" />
    </div>

    <div class="scorewrap">
        @if ($match->countsInStats())
            <div class="scorebox {{ $match->result() }}" aria-label="{{ $match->resultLabel() }}: {{ $team->name }} {{ $match->goals_for }}, {{ $match->opponent->name }} {{ $match->goals_against }}">
                <span aria-hidden="true">{{ $match->goals_for }}</span><span class="x" aria-hidden="true">×</span><span aria-hidden="true">{{ $match->goals_against }}</span>
            </div>
            @if ($match->status === \App\Enums\MatchStatus::Walkover)
                <div class="lbl">W.O.</div>
            @endif
        @elseif ($match->status === \App\Enums\MatchStatus::Scheduled)
            <div class="scorebox scheduled">{{ $match->kickoff_at ? substr($match->kickoff_at, 0, 5) : 'A definir' }}</div>
            <div class="lbl">Agendada</div>
        @else
            <div class="scorebox cancelled">Cancelada</div>
        @endif
    </div>

    <div class="side">
        <x-shield :team="$match->opponent" :size="$compact ? 28 : 36" :lazy="true" />
        <span class="nm">{{ $match->opponent->name }}@if (! $isHome) {!! $home !!}@endif
            @if (! $compact && $match->opponent->reference)
                <small>{{ $match->opponent->reference }}</small>
            @endif
        </span>
    </div>

    @unless ($compact)
        <div class="acts">
            @if ($match->countsInStats())
                <button type="button" class="btn btn-icon btn-sm btn-label-info" title="Texto para o Instagram" aria-label="Texto para o Instagram"
                    data-instagram-url="{{ route('admin.matches.instagram', $match) }}">
                    <i class="bx bxl-instagram"></i>
                </button>
                @if ($goalsRoute)
                    <a class="btn btn-icon btn-sm btn-label-primary" href="{{ route($goalsRoute, $match) }}" title="Gols" aria-label="Gols da partida">
                        <i class="bx bx-football"></i>
                    </a>
                @endif
            @endif
            <div class="dropdown">
                <button type="button" class="btn btn-icon btn-sm btn-text-secondary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Ações da partida">
                    <i class="bx bx-dots-vertical-rounded"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end">
                    <a class="dropdown-item" href="{{ route('admin.matches.edit', $match) }}"><i class="bx bx-edit-alt me-1"></i>Editar</a>
                    <button type="button" class="dropdown-item text-danger" data-match-delete
                        data-url="{{ route('admin.matches.destroy', $match) }}"
                        data-description="{{ $match->title($team) }} · {{ $match->played_on->format('d/m/Y') }}">
                        <i class="bx bx-trash me-1"></i>Excluir
                    </button>
                </div>
            </div>
        </div>
    @endunless

    @if ($scorers !== '' || $pending > 0)
        <div class="extra">
            @if ($scorers !== '')
                <i class="bx bx-football" aria-hidden="true"></i> {{ $scorers }}
            @endif
            @if ($pending > 0)
                <span class="badge bg-warning">falta{{ $pending > 1 ? 'm' : '' }} {{ $pending }} {{ $pending > 1 ? 'gols' : 'gol' }}</span>
            @endif
        </div>
    @endif
</div>
