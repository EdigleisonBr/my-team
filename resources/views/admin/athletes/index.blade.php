{{-- Atletas (seção 6.3.7): lista com filtro, criar e editar no painel lateral --}}
@extends('layouts.admin')

@section('title', 'Atletas')
@section('inline-errors', '1') {{-- o painel reabre com o erro ao lado do campo --}}

@push('scripts')
    @vite('resources/js/admin/athletes.js')
@endpush

@php
    // Depois de um erro de validação o painel reabre no mesmo modo (novo ou edição)
    $editingId = old('athlete_id');
    $formAction = $editingId ? route('admin.athletes.update', $editingId) : route('admin.athletes.store');
    $reopenForm = $errors->any();
@endphp

@section('content')
    <div class="card">
        <div class="card-header d-flex flex-wrap gap-3 align-items-center">
            <h5 class="mb-0 flex-grow-1">Atletas <span class="badge bg-label-primary ms-1" data-athlete-count>{{ $athletes->count() }}</span></h5>
            <div class="btn-group" role="group" aria-label="Situação">
                <a href="{{ route('admin.athletes.index') }}" class="btn btn-sm btn-outline-secondary {{ $active ? 'active' : '' }}" @if ($active) aria-current="page" @endif>
                    Ativos <span class="ms-1 opacity-75">{{ $activeCount }}</span>
                </a>
                <a href="{{ route('admin.athletes.index', ['status' => 'inactive']) }}" class="btn btn-sm btn-outline-secondary {{ $active ? '' : 'active' }}" @unless ($active) aria-current="page" @endunless>
                    Inativos <span class="ms-1 opacity-75">{{ $inactiveCount }}</span>
                </a>
            </div>
            <div class="input-group input-group-merge" style="max-width: 240px">
                <span class="input-group-text"><i class="bx bx-search"></i></span>
                <input type="search" class="form-control" placeholder="Buscar" aria-label="Buscar por apelido ou nome" data-athlete-search>
            </div>
            <button type="button" class="btn btn-primary" data-athlete-new><i class="bx bx-plus me-1"></i>Novo atleta</button>
        </div>

        @if ($athletes->isEmpty())
            <div class="card-body text-center py-5 border-top">
                <i class="bx bx-group text-muted" style="font-size: 3rem" aria-hidden="true"></i>
                @if ($active)
                    <p class="mt-2 mb-3 text-muted">Nenhum atleta cadastrado ainda. Só o apelido é obrigatório.</p>
                    <button type="button" class="btn btn-primary" data-athlete-new><i class="bx bx-plus me-1"></i>Cadastrar o primeiro</button>
                @else
                    <p class="mt-2 mb-0 text-muted">Nenhum atleta inativo.</p>
                @endif
            </div>
        @else
            <div class="table-responsive text-nowrap">
                <table class="table table-hover table-compact-sm athletes-table mb-0">
                    <thead>
                        <tr>
                            <th>Atleta</th>
                            <th><span class="d-none d-md-inline">Aniversário</span><i class="bx bx-cake d-md-none align-middle" title="Aniversário" aria-hidden="true"></i><span class="visually-hidden d-md-none">Aniversário</span></th>
                            <th class="d-none d-md-table-cell">Celular</th>
                            {{-- No celular a coluna mostra só os botões de copiar, para a tabela não alargar --}}
                            <th class="text-nowrap position-relative">
                                <span class="d-none d-md-inline">Instagram</span>
                                <i class="bx bxl-instagram d-md-none align-middle" aria-hidden="true"></i>
                                @if ($athletes->whereNotNull('instagram')->isNotEmpty())
                                    <button type="button" class="btn btn-icon btn-sm btn-text-primary ms-1" data-copy-all-instagram
                                        title="Copiar todos os Instagrams da lista" aria-label="Copiar todos os Instagrams da lista">
                                        <i class="bx bx-copy" aria-hidden="true"></i>
                                    </button>
                                    <span class="copy-feedback" data-copy-all-feedback role="status" aria-live="polite"></span>
                                @endif
                            </th>
                            <th class="text-center">Ativo</th>
                            <th><span class="visually-hidden">Ações</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($athletes as $athlete)
                            @php($hasGoals = $athlete->goals_count + $athlete->conceded_goals_count > 0)
                            <tr data-athlete-row data-search="{{ $athlete->nickname }} {{ $athlete->full_name }}" @if ($athlete->instagram) data-instagram="{{ $athlete->instagram }}" @endif>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar avatar-sm flex-shrink-0"><span class="avatar-initial rounded-circle bg-label-primary">{{ $athlete->initials() }}</span></span>
                                        <div>
                                            <b>{{ $athlete->nickname }}</b>
                                            @if ($athlete->is_goalkeeper)
                                                <span class="badge bg-label-warning">Goleiro</span>
                                            @endif
                                            @if ($athlete->full_name)
                                                <div class="small text-muted">{{ $athlete->full_name }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td>{!! $athlete->birth_date ? e($athlete->birth_date->format('d/m')) : '<span class="text-muted">—</span>' !!}</td>
                                <td class="d-none d-md-table-cell">{!! $athlete->phone ? e($athlete->phone) : '<span class="text-muted">—</span>' !!}</td>
                                <td class="text-nowrap">
                                    @if ($athlete->instagram)
                                        <a href="https://instagram.com/{{ $athlete->instagram }}" target="_blank" rel="noopener" class="d-none d-md-inline">{{ '@'.$athlete->instagram }}</a>
                                        <button type="button" class="btn btn-icon btn-sm btn-text-secondary ms-md-1" data-copy-instagram="{{ '@'.$athlete->instagram }}"
                                            title="Copiar {{ '@'.$athlete->instagram }}" aria-label="Copiar o Instagram de {{ $athlete->nickname }}">
                                            <i class="bx bx-copy" aria-hidden="true"></i>
                                        </button>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    {{-- Ativar/inativar direto na lista, sem abrir a edição --}}
                                    <form method="POST" action="{{ route('admin.athletes.status', $athlete) }}" class="d-inline-flex justify-content-center">
                                        @csrf
                                        @method('PUT')
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" role="switch" data-status-switch @checked($athlete->is_active)
                                                aria-label="{{ $athlete->nickname }} ativo" title="{{ $athlete->is_active ? 'Ativo: toque para inativar' : 'Inativo: toque para reativar' }}">
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button type="button" class="btn btn-icon btn-sm btn-text-secondary" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Ações de {{ $athlete->nickname }}">
                                            <i class="bx bx-dots-vertical-rounded"></i>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-end">
                                            <button type="button" class="dropdown-item" data-athlete-edit
                                                data-url="{{ route('admin.athletes.update', $athlete) }}"
                                                data-athlete='@json($athlete->formData())'>
                                                <i class="bx bx-edit-alt me-1"></i>Editar
                                            </button>
                                            <form method="POST" action="{{ route('admin.athletes.status', $athlete) }}">
                                                @csrf
                                                @method('PUT')
                                                <button type="submit" class="dropdown-item">
                                                    @if ($athlete->is_active)
                                                        <i class="bx bx-user-x me-1"></i>Inativar
                                                    @else
                                                        <i class="bx bx-user-check me-1"></i>Reativar
                                                    @endif
                                                </button>
                                            </form>
                                            <div class="dropdown-divider"></div>
                                            @if ($hasGoals)
                                                <span class="dropdown-item disabled text-wrap" style="max-width: 220px">
                                                    <i class="bx bx-trash me-1"></i>Excluir
                                                    <small class="d-block">Tem gols lançados: só pode inativar.</small>
                                                </span>
                                            @else
                                                <button type="button" class="dropdown-item text-danger" data-athlete-delete
                                                    data-url="{{ route('admin.athletes.destroy', $athlete) }}" data-name="{{ $athlete->nickname }}">
                                                    <i class="bx bx-trash me-1"></i>Excluir
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                        <tr data-athlete-empty hidden>
                            <td colspan="6" class="text-center text-muted py-4">Nenhum atleta encontrado.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Painel lateral: o mesmo formulário para criar e editar --}}
    <div class="offcanvas offcanvas-end" tabindex="-1" id="athlete-form-panel" aria-labelledby="athlete-form-title"
        data-store-url="{{ route('admin.athletes.store') }}" @if ($reopenForm) data-open-on-load @endif>
        <div class="offcanvas-header">
            <h5 class="offcanvas-title" id="athlete-form-title">{{ $editingId ? 'Editar atleta' : 'Novo atleta' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fechar"></button>
        </div>
        <div class="offcanvas-body">
            <form method="POST" action="{{ $formAction }}" novalidate data-athlete-form>
                @csrf
                <input type="hidden" name="_method" value="PUT" @disabled(! $editingId) data-method>
                <input type="hidden" name="athlete_id" value="{{ $editingId }}" data-field="id">

                <div class="mb-3">
                    <label class="form-label" for="nickname">Apelido <span class="text-danger">*</span></label>
                    <input id="nickname" name="nickname" value="{{ old('nickname') }}" maxlength="40" required data-field="nickname"
                        placeholder="Como aparece nos jogos e na artilharia" class="form-control @error('nickname') is-invalid @enderror">
                    @error('nickname')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="full_name">Nome completo <span class="text-muted">(opcional)</span></label>
                    <input id="full_name" name="full_name" value="{{ old('full_name') }}" maxlength="120" data-field="full_name"
                        class="form-control @error('full_name') is-invalid @enderror">
                    @error('full_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="birth_date">Data de nascimento <span class="text-muted">(opcional)</span></label>
                    <input type="date" id="birth_date" name="birth_date" value="{{ old('birth_date') }}" max="{{ today()->format('Y-m-d') }}" data-field="birth_date"
                        class="form-control @error('birth_date') is-invalid @enderror">
                    @error('birth_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @else
                        <div class="form-text">Usada só para a lista de aniversariantes (dia e mês).</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="phone">Celular <span class="text-muted">(opcional)</span></label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" inputmode="tel" maxlength="20" data-phone data-field="phone"
                        placeholder="(16) 99999-9999" class="form-control @error('phone') is-invalid @enderror">
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label class="form-label" for="instagram">Instagram <span class="text-muted">(opcional)</span></label>
                    <div class="input-group has-validation">
                        <span class="input-group-text">@</span>
                        <input id="instagram" name="instagram" value="{{ old('instagram') }}" maxlength="80" autocapitalize="none" data-field="instagram"
                            class="form-control @error('instagram') is-invalid @enderror">
                        @error('instagram')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="form-text">Usado no texto pronto para o Instagram. Não aparece na página pública.</div>
                </div>

                <div class="form-check form-switch mb-2">
                    <input type="hidden" name="is_goalkeeper" value="0">
                    <input class="form-check-input" type="checkbox" id="is_goalkeeper" name="is_goalkeeper" value="1" data-field="is_goalkeeper" @checked(old('is_goalkeeper'))>
                    <label class="form-check-label" for="is_goalkeeper">É goleiro</label>
                </div>
                <div class="form-check form-switch mb-4">
                    <input type="hidden" name="is_active" value="0">
                    <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" data-field="is_active" @checked(old('is_active', true))>
                    <label class="form-check-label" for="is_active">Ativo</label>
                </div>

                <button type="submit" class="btn btn-primary w-100"><i class="bx bx-save me-1"></i>Salvar</button>
            </form>
        </div>
    </div>

    {{-- Confirmação de exclusão (ações destrutivas sempre em modal) --}}
    <div class="modal fade" id="athlete-delete-modal" tabindex="-1" aria-labelledby="athlete-delete-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content">
                <div class="modal-body text-center p-4">
                    <i class="bx bx-trash text-danger" style="font-size: 2.5rem" aria-hidden="true"></i>
                    <h5 class="mt-2" id="athlete-delete-title">Excluir <span data-delete-name></span>?</h5>
                    <p class="text-muted mb-0">O cadastro é apagado de vez. Se ele só parou de jogar, prefira "Inativar".</p>
                </div>
                <div class="modal-footer justify-content-center">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <form method="POST" action="" data-delete-form>
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger">Excluir</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
