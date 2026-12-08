{{-- Campo de senha com o ícone de olho para mostrar/ocultar (params: $id, $name, $autocomplete, $autofocus opcional) --}}
<div class="input-group input-group-merge @error($name) is-invalid @enderror">
    <input type="password" id="{{ $id }}" name="{{ $name }}" autocomplete="{{ $autocomplete }}"
        class="form-control @error($name) is-invalid @enderror" placeholder="••••••••" required @if ($autofocus ?? false) autofocus @endif>
    <button type="button" class="input-group-text cursor-pointer password-eye" data-toggle-password="{{ $id }}" aria-pressed="false" aria-label="Mostrar a senha">
        <i class="bx bx-hide" aria-hidden="true"></i>
    </button>
</div>
