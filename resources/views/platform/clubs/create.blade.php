{{-- Novo cliente: cria o time no catálogo, o cliente e o usuário, e gera o convite para mandar pelo WhatsApp (RN-C01) --}}
@extends('layouts.platform')

@section('title', 'Novo cliente')

@push('scripts')
    @vite('resources/js/platform/clubs.js')
@endpush

@section('content')
    <div class="row justify-content-center">
        <div class="col-xl-7">
            <div class="card">
                <div class="card-header d-flex align-items-center">
                    <h5 class="mb-0 flex-grow-1">Novo cliente</h5>
                    <a href="{{ route('platform.clubs.index') }}" class="btn btn-sm btn-outline-secondary"><i class="bx bx-arrow-back me-1"></i>Voltar</a>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('platform.clubs.store') }}" novalidate>
                        @csrf
                        <h6 class="text-muted text-uppercase small">Time</h6>
                        <div class="mb-3">
                            <label class="form-label" for="team_name">Nome do time</label>
                            <input id="team_name" name="team_name" value="{{ old('team_name') }}" maxlength="80"
                                class="form-control @error('team_name') is-invalid @enderror" required autofocus>
                            @error('team_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-4">
                            <label class="form-label" for="reference">Referência <span class="text-muted">(opcional)</span></label>
                            <input id="reference" name="reference" value="{{ old('reference') }}" maxlength="80"
                                class="form-control @error('reference') is-invalid @enderror" placeholder="Ex.: bairro, cidade ou nome do dono">
                            @error('reference')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @else
                                <div class="form-text">Diferencia times com o mesmo nome. Se o time já existir no catálogo como adversário, ele passa a ser deste cliente.</div>
                            @enderror
                        </div>

                        <h6 class="text-muted text-uppercase small">Responsável</h6>
                        <div class="mb-3">
                            <label class="form-label" for="responsible_name">Nome</label>
                            <input id="responsible_name" name="responsible_name" value="{{ old('responsible_name') }}" maxlength="120"
                                class="form-control @error('responsible_name') is-invalid @enderror" required>
                            @error('responsible_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="phone">Celular / WhatsApp</label>
                                <input type="tel" id="phone" name="phone" value="{{ \App\Support\PhoneNumber::forInput(old('phone')) }}" inputmode="tel"
                                    autocomplete="off" placeholder="(16) 99999-9999" data-phone
                                    class="form-control @error('phone') is-invalid @enderror" required>
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @else
                                    <div class="form-text">Recebe o convite pelo WhatsApp e é com ele que o responsável entra no sistema.</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="email">E-mail <span class="text-muted">(opcional)</span></label>
                                <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="off"
                                    class="form-control @error('email') is-invalid @enderror">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @else
                                    <div class="form-text">Se informar, o convite também vai por e-mail e ele pode entrar com o e-mail.</div>
                                @enderror
                            </div>
                        </div>

                        <h6 class="text-muted text-uppercase small">Assinatura</h6>
                        <div class="mb-4" style="max-width: 220px">
                            <label class="form-label" for="active_until">Ativo até</label>
                            <input type="date" id="active_until" name="active_until" value="{{ old('active_until', today()->addYear()->toDateString()) }}"
                                class="form-control @error('active_until') is-invalid @enderror" required>
                            @error('active_until')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bx bx-check me-1"></i>Cadastrar</button>
                            <a href="{{ route('platform.clubs.index') }}" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
