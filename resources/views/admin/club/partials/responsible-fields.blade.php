{{-- Passo 2 / Dados do time: responsável pelo time --}}
<div class="mb-3">
    <label class="form-label" for="responsible_name">Nome do responsável</label>
    <input id="responsible_name" name="responsible_name" value="{{ old('responsible_name', $club->responsible_name) }}" maxlength="120"
        class="form-control @error('responsible_name') is-invalid @enderror" required>
    @error('responsible_name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label" for="responsible_phone">Celular / WhatsApp <span class="text-muted">(opcional)</span></label>
    <input type="tel" id="responsible_phone" name="responsible_phone" value="{{ old('responsible_phone', $club->responsible_phone) }}"
        inputmode="tel" autocomplete="tel" maxlength="20" placeholder="(16) 99999-9999" data-phone
        class="form-control @error('responsible_phone') is-invalid @enderror">
    @error('responsible_phone')
        <div class="invalid-feedback">{{ $message }}</div>
    @else
        <div class="form-text">Usado só pelo suporte do Meu Time. Não aparece na página pública.</div>
    @enderror
</div>
