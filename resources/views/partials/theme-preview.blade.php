{{-- Amostra provisória dos componentes do tema verde-petróleo (some quando as telas reais existirem) --}}
<div class="alert alert-primary d-flex align-items-center gap-2" role="status">
    <i class="bx bx-info-circle fs-4"></i>
    <span>Área em construção. As telas desta área chegam nas próximas etapas.</span>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Tema do sistema</h5></div>
            <div class="card-body">
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-primary">Primário</button>
                    <button type="button" class="btn btn-outline-primary">Contorno</button>
                    <button type="button" class="btn btn-label-primary">Suave</button>
                    <button type="button" class="btn btn-success">Vitória</button>
                    <button type="button" class="btn btn-danger">Derrota</button>
                </div>
                <ul class="nav nav-pills mb-3">
                    <li class="nav-item"><button type="button" class="nav-link active">Todas</button></li>
                    <li class="nav-item"><button type="button" class="nav-link">Realizadas</button></li>
                    <li class="nav-item"><button type="button" class="nav-link">Agendadas</button></li>
                </ul>
                <div class="d-flex flex-wrap gap-2 mb-3">
                    <span class="badge bg-primary">Primário</span>
                    <span class="badge bg-label-primary">Criado por você</span>
                    <span class="badge bg-label-info">Agendada</span>
                    <span class="badge bg-label-warning">W.O.</span>
                    <span class="badge bg-label-secondary">Cancelada</span>
                </div>
                <label class="form-label" for="theme-sample">Campo de exemplo</label>
                <input id="theme-sample" class="form-control" placeholder="O foco usa a cor primária">
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header"><h5 class="mb-0">Escudos gerados</h5></div>
            <div class="card-body d-flex flex-wrap gap-3 align-items-center">
                @foreach ([
                    ['name' => 'Meu Time', 'primary_color' => null, 'secondary_color' => null, 'tertiary_color' => null],
                    ['name' => 'Amigos FC', 'primary_color' => '#d4a017', 'secondary_color' => '#1e3a8a', 'tertiary_color' => null],
                    ['name' => 'Toca e Passa FC', 'primary_color' => '#b91c1c', 'secondary_color' => '#111827', 'tertiary_color' => '#ffffff'],
                    ['name' => 'Borracharia', 'primary_color' => '#e5e7eb', 'secondary_color' => '#111827', 'tertiary_color' => null],
                ] as $sample)
                    <div class="text-center">
                        <x-shield :team="(object) ($sample + ['shield_path' => null])" :size="56" />
                        <div class="small text-muted mt-1">{{ $sample['name'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
