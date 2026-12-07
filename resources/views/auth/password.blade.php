{{-- Alterar senha: senha atual, nova senha e confirmação --}}
@extends($layout)

@section('title', 'Alterar senha')
@section('inline-errors', '1')

@section('content')
    <div class="row">
        <div class="col-md-8 col-lg-6">
            <form method="POST" action="{{ $action }}" class="card" novalidate>
                @csrf
                @method('PUT')
                <div class="card-header"><h5 class="mb-0">Alterar senha</h5></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Senha atual</label>
                        <input type="password" id="current_password" name="current_password" autocomplete="current-password" required
                            class="form-control @error('current_password') is-invalid @enderror">
                        @error('current_password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="password">Nova senha</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" required minlength="8"
                            class="form-control @error('password') is-invalid @enderror">
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @else
                            <div class="form-text">Mínimo de 8 caracteres.</div>
                        @enderror
                    </div>
                    <div class="mb-1">
                        <label class="form-label" for="password_confirmation">Repita a nova senha</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required class="form-control">
                    </div>
                </div>
                <div class="card-footer d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary"><i class="bx bx-key me-1"></i>Alterar senha</button>
                </div>
            </form>
        </div>
    </div>
@endsection
