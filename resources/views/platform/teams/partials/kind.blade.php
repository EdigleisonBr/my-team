{{-- Origem do time no catálogo: cliente, criado por um cliente ou do catálogo --}}
@if ($team->club)
    <a href="{{ route('platform.clubs.edit', $team->club) }}" class="badge bg-label-primary">Cliente</a>
@elseif ($team->createdByClub)
    <span class="badge bg-label-secondary">Criado por {{ $team->createdByClub->team->name }}</span>
@else
    <span class="badge bg-label-secondary">Catálogo</span>
@endif
