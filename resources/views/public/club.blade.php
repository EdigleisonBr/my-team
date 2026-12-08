{{-- Página pública do time (seção 6.2.1): celular primeiro, duas colunas no desktop. Sem dados pessoais (RN-A05) --}}
@extends('layouts.public')

@php
    $stats = $page['stats'] ?? null;
    $pageTitle = $team->name.($competition ? ' · '.$competition->name : '');

    // RN-W03: resumo para a prévia no WhatsApp
    $summary = 'Jogos, gols e artilharia do '.$team->name.'.';
    if ($stats && $stats->played > 0) {
        $summary = $stats->wins.' '.($stats->wins === 1 ? 'vitória' : 'vitórias').' em '.$stats->played.' '.($stats->played === 1 ? 'jogo' : 'jogos');
        if ($leaders->isNotEmpty()) {
            $goals = $leaders->first()->goals;
            $summary .= ' · Artilheiro: '.$leaders->pluck('nickname')->join(', ', ' e ').' ('.$goals.' '.($goals === 1 ? 'gol' : 'gols').')';
        }
    }

    $shareText = 'Acompanhe o '.$team->name.($competition ? ' no '.$competition->name : '').': '.$url;
    $replay = $page ? \App\Support\ScorerReplay::from($page['matches'], $team) : null;
    $podium = $page ? collect([1, 0, 2])->map(fn ($index) => [$index, $page['ranking']->get($index)])->filter(fn ($item) => $item[1] !== null) : collect();
@endphp

@section('title', $pageTitle.' · Meu Time')

@push('meta')
    <meta name="description" content="{{ $summary }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Meu Time">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $summary }}">
    <meta property="og:url" content="{{ $url }}">
    @if ($team->shieldUrl())
        <meta property="og:image" content="{{ $team->shieldUrl() }}">
        <meta property="og:image:width" content="256">
        <meta property="og:image:height" content="256">
        <meta property="og:image:alt" content="Escudo {{ $team->name }}">
    @endif
    <meta name="twitter:card" content="summary">
    <link rel="canonical" href="{{ $url }}">
@endpush

@push('styles')
    <style>
        :root { --team-primary: {{ $theme->primary }}; --team-secondary: {{ $theme->secondary }}; --team-dark: {{ $theme->dark }}; }
    </style>
@endpush

@push('scripts')
    @vite('resources/js/public/club.js')
@endpush

@section('content')
    <header class="team-hero">
        <div class="wrap">
            <div class="brand">
                <x-shield :team="$team" :size="64" />
                <div class="min-w-0">
                    <h1>{{ $team->name }}</h1>
                    @if ($team->reference)
                        <div class="city">{{ $team->reference }}</div>
                    @endif
                    @if ($theme->swatches)
                        <div class="colors" aria-hidden="true">
                            @foreach ($theme->swatches as $color)
                                <span style="background: {{ $color }}"></span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <div class="hero-actions">
                <a class="share-btn" href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener">
                    <i class="bx bxl-whatsapp" aria-hidden="true"></i> Compartilhar
                </a>
                @if ($competitions->count() > 1)
                    <div class="comp-picker">
                        <label for="competition">Campeonato</label>
                        <select id="competition" data-navigate>
                            @foreach ($competitions as $option)
                                <option value="{{ route('club.competition', [$club, $option->slug]) }}" @selected($option->is($competition))>
                                    {{ $option->name }}{{ $option->isOngoing() ? '' : ' (encerrado)' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @elseif ($competition)
                    <div class="comp-picker">
                        <span class="label">Campeonato</span>
                        <div class="comp-single">{{ $competition->name }}{{ $competition->isOngoing() ? '' : ' (encerrado)' }}</div>
                    </div>
                @endif
            </div>
        </div>
    </header>

    <main class="page">
        <nav class="tabs-sticky" aria-label="Seções da página">
            <div class="inner">
                @if ($page)
                    <a href="#resumo" class="active">Resumo</a>
                    <a href="#jogos">Jogos</a>
                    <a href="#artilharia">Artilharia</a>
                @endif
                <a href="#aniversarios" @class(['active' => ! $page])>Aniversários</a>
            </div>
        </nav>

        <div class="layout-2">
            <div>
                @if (! $page)
                    <section class="card-x text-center text-muted" id="resumo">O time ainda não cadastrou campeonatos.</section>
                @else
                    {{-- Último jogo em destaque (RN-E03) --}}
                    <section class="card-x last-match" id="resumo">
                        @if ($last = $page['lastMatch'])
                            @php $sides = $last->sides($team); @endphp
                            <div class="label">
                                <span><i class="bx bx-time-five" aria-hidden="true"></i> Último jogo · {{ $last->date->translatedFormat('D, d/m') }}</span>
                                <span class="result-pill {{ $last->result() }}">{{ $last->resultLabel() }}</span>
                            </div>
                            <div class="scoreboard">
                                <div>
                                    <x-shield :team="$sides[0]['team']" :size="56" />
                                    <div class="t-name">{{ $sides[0]['team']->name }}</div>
                                </div>
                                <div class="score" aria-label="Placar {{ $sides[0]['goals'] }} a {{ $sides[1]['goals'] }}">{{ $sides[0]['goals'] }}<small>×</small>{{ $sides[1]['goals'] }}</div>
                                <div>
                                    <x-shield :team="$sides[1]['team']" :size="56" />
                                    <div class="t-name">{{ $sides[1]['team']->name }}</div>
                                </div>
                            </div>
                            @if ($last->status === \App\Enums\MatchStatus::Walkover)
                                <div class="scorers-line"><span class="badge-soft wo">W.O.</span></div>
                            @elseif ($last->scorers)
                                <div class="scorers-line">
                                    @foreach ($last->scorers as [$name, $quantity])
                                        <span class="scorer-chip"><i class="bx bx-football" aria-hidden="true"></i> {{ $name }}{{ $quantity > 1 ? ' ×'.$quantity : '' }}</span>
                                    @endforeach
                                </div>
                            @endif
                        @else
                            <div class="section-title mb-1"><i class="bx bx-time-five" aria-hidden="true"></i> Último jogo</div>
                            <p class="text-muted mb-0">Nenhum jogo realizado neste campeonato ainda.</p>
                        @endif
                    </section>

                    {{-- Próximo jogo --}}
                    @if ($next = $page['nextMatch'])
                        <section class="card-x">
                            <div class="d-flex align-items-center gap-3">
                                <x-shield :team="$next->opponent" :size="42" />
                                <div class="flex-grow-1 min-w-0">
                                    <div class="section-title mb-1"><i class="bx bx-calendar" aria-hidden="true"></i> Próximo jogo</div>
                                    @php $nextSides = $next->sides($team); @endphp
                                    <b class="text-break">{{ $nextSides[0]['team']->name }} × {{ $nextSides[1]['team']->name }}</b>
                                    <div class="text-muted small">
                                        {{ $next->date->isToday() ? 'Hoje' : $next->date->translatedFormat('D, d/m') }}@if ($next->kickoff) às {{ $next->kickoff }}@endif
                                        · {{ $next->venue === \App\Enums\Venue::Home ? 'em casa' : 'fora' }}
                                    </div>
                                </div>
                            </div>
                        </section>
                    @endif

                    {{-- Lista de jogos do campeonato --}}
                    <section id="jogos">
                        <h2 class="section-title"><i class="bx bx-football" aria-hidden="true"></i> Jogos</h2>
                        @forelse ($page['matches'] as $match)
                            <article class="match">
                                <div class="strip {{ $match->stripClass() }}" aria-hidden="true"></div>
                                <div class="body">
                                    <div class="meta">
                                        <span>{{ $match->date->translatedFormat('D, d/m') }}@if ($match->kickoff) · {{ $match->kickoff }}@endif</span>
                                        <span>
                                            @if ($match->venue === \App\Enums\Venue::Home)
                                                <i class="bx bx-home" aria-hidden="true"></i> Casa
                                            @else
                                                Fora
                                            @endif
                                        </span>
                                    </div>
                                    @if ($match->countsInStats())
                                        @foreach ($match->sides($team) as $side)
                                            <div @class(['row-team', 'loser' => $side['loser']])>
                                                <x-shield :team="$side['team']" :size="28" lazy />
                                                <span class="nm">{{ $side['team']->name }}</span>
                                                <span class="gl">{{ $side['goals'] }}</span>
                                            </div>
                                        @endforeach
                                        @if ($match->status === \App\Enums\MatchStatus::Walkover)
                                            <div class="scorers">
                                                <span class="badge-soft wo">W.O.</span>
                                                {{ $match->result() === 'win' ? 'vitória por ausência do adversário' : 'derrota por ausência' }}
                                            </div>
                                        @elseif ($match->scorers)
                                            <div class="scorers"><i class="bx bx-football" aria-hidden="true"></i> {{ $match->scorersText() }}</div>
                                        @endif
                                    @else
                                        <div class="row-team">
                                            <x-shield :team="$match->opponent" :size="28" lazy />
                                            <span class="nm">{{ $match->opponent->name }}</span>
                                            @if ($match->status === \App\Enums\MatchStatus::Scheduled)
                                                <span class="badge-soft next">Agendado</span>
                                            @else
                                                <span class="badge-soft cancel">Cancelado</span>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="card-x text-muted">Nenhum jogo cadastrado neste campeonato.</div>
                        @endforelse
                    </section>
                @endif
            </div>

            <aside class="aside-sticky">
                @if ($page)
                    {{-- Campanha (seção 5.8) --}}
                    <section class="card-x">
                        <h2 class="section-title"><i class="bx bx-bar-chart-alt-2" aria-hidden="true"></i> Campanha</h2>
                        <div class="stats-grid">
                            <div class="stat"><b>{{ $stats->played }}</b><span>Jogos</span></div>
                            <div class="stat v"><b>{{ $stats->wins }}</b><span>Vitórias</span></div>
                            <div class="stat e"><b>{{ $stats->draws }}</b><span>Empates</span></div>
                            <div class="stat d"><b>{{ $stats->losses }}</b><span>Derrotas</span></div>
                        </div>
                        <div class="stats-wide">
                            <div class="stat"><b>{{ $stats->goalsFor }}</b><span>Gols feitos</span></div>
                            <div class="stat"><b>{{ $stats->goalsAgainst }}</b><span>Gols sofridos</span></div>
                            <div class="stat"><b>{{ $stats->balance() > 0 ? '+' : '' }}{{ $stats->balance() }}</b><span>Saldo</span></div>
                        </div>
                        <div class="mt-3 d-flex justify-content-between small"><b>Aproveitamento</b><b>{{ $stats->successRateText() }}</b></div>
                        <div class="pct-bar" role="progressbar" aria-label="Aproveitamento" aria-valuemin="0" aria-valuemax="100"
                            aria-valuenow="{{ $stats->successRate() ?? 0 }}"><div style="width: {{ $stats->successRate() ?? 0 }}%"></div></div>
                    </section>

                    {{-- Artilharia: pódio 2º, 1º, 3º e o restante, com empates dividindo a posição (RN-E01) --}}
                    <section class="card-x" id="artilharia">
                        <div class="d-flex align-items-center mb-3">
                            <h2 class="section-title mb-0 flex-grow-1"><i class="bx bx-trophy" aria-hidden="true"></i> Artilharia</h2>
                            @if ($replay)
                                <button type="button" class="replay-open" data-replay-open><i class="bx bx-play" aria-hidden="true"></i> Evolução</button>
                            @endif
                        </div>
                        @if ($page['ranking']->isEmpty())
                            <p class="text-muted mb-0">Nenhum gol de atleta neste campeonato ainda.</p>
                        @else
                            <div class="podium">
                                @foreach ($podium as [$index, $scorer])
                                    <div class="p p{{ min($scorer->position, 3) }}">
                                        {{-- A colocação fica no círculo, em destaque --}}
                                        <div class="avatar-i">{{ $scorer->position }}º</div>
                                        <b class="text-break">{{ $scorer->nickname }}</b>
                                        <div class="g">{{ $scorer->goals }}</div>
                                    </div>
                                @endforeach
                            </div>
                            @if ($page['ranking']->count() > 3)
                                <ul class="rank-list">
                                    @foreach ($page['ranking']->slice(3) as $scorer)
                                        <li><span class="pos">{{ $scorer->position }}º</span><span class="nm text-break">{{ $scorer->nickname }}</span><span class="gl">{{ $scorer->goals }}</span></li>
                                    @endforeach
                                </ul>
                            @endif
                        @endif
                    </section>
                @endif

                {{-- Aniversariantes do mês: só apelido e dia (RN-E04, RN-A05) --}}
                <section class="card-x" id="aniversarios">
                    <h2 class="section-title"><i class="bx bx-cake" aria-hidden="true"></i> Aniversariantes de {{ today()->translatedFormat('F') }}</h2>
                    @if ($birthdays->isEmpty())
                        <p class="text-muted mb-0">Nenhum aniversariante este mês.</p>
                    @else
                        <div class="bday">
                            @foreach ($birthdays as $athlete)
                                <div @class(['b', 'today' => $athlete->hasBirthdayOn(today())])>
                                    <div class="d">{{ $athlete->birth_date->format('d') }}</div>
                                    <div class="n">{{ $athlete->nickname }}</div>
                                    @if ($athlete->hasBirthdayOn(today()))
                                        <div class="small">🎂 hoje</div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </section>
            </aside>
        </div>

        <div class="footer-x"><a href="{{ route('home') }}">Meu Time</a> - {{ $team->name }} | Desenvolvido por EbrTech</div>
    </main>

    {{-- Replay da artilharia: a evolução jogo a jogo, montada no navegador a partir dos jogos da página --}}
    @if ($replay)
        <dialog class="replay" data-replay aria-labelledby="replay-title">
            <div class="replay-hd">
                <i class="bx bx-trophy" aria-hidden="true"></i>
                <div class="flex-grow-1 min-w-0">
                    <div id="replay-title" class="replay-title">Evolução da artilharia</div>
                    <div class="replay-sub text-truncate">{{ $team->name }} · {{ $competition->name }}</div>
                </div>
                <button type="button" class="replay-close" data-replay-close aria-label="Fechar"><i class="bx bx-x" aria-hidden="true"></i></button>
            </div>
            <div class="replay-match" aria-live="polite">
                <div class="replay-match-n" data-replay-n></div>
                <div class="replay-match-score" data-replay-score></div>
                <div class="replay-match-scorers" data-replay-scorers></div>
            </div>
            <div class="replay-list" data-replay-list></div>
            <div class="replay-ft">
                <button type="button" class="replay-play" data-replay-play aria-label="Reproduzir"><i class="bx bx-play" aria-hidden="true"></i></button>
                <input type="range" class="form-range flex-grow-1" min="0" max="{{ count($replay['matches']) }}" step="1" value="0" aria-label="Escolher o jogo" data-replay-range>
                <span class="replay-count" data-replay-count></span>
            </div>
        </dialog>
        <script type="application/json" id="replay-data">@json($replay)</script>
    @endif
@endsection
