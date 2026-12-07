{{-- Passo 3 / Dados do time: endereço público com checagem em tempo real (RN-S01 a S03) --}}
@php($host = preg_replace('#^https?://#', '', rtrim(url('/'), '/')).'/')
<label class="form-label" for="slug">Endereço da página</label>
<div class="input-group slug-input">
    <span class="input-group-text">{{ $host }}</span>
    <input id="slug" name="slug" value="{{ old('slug', $club->slug) }}" maxlength="60" autocomplete="off" spellcheck="false"
        data-slug-input data-check-url="{{ route('admin.onboarding.slug') }}" data-host="{{ $host }}"
        class="form-control @error('slug') is-invalid @enderror" required aria-describedby="slug-message">
</div>
<div class="form-text" id="slug-message" data-slug-message aria-live="polite">
    @error('slug')
        <span class="text-danger"><i class="bx bx-x"></i> {{ $message }}</span>
    @else
        Só letras minúsculas, números e hífen, de 3 a 60 caracteres.
    @enderror
</div>
