{{-- Passo 1 / Dados do time: nome, referência, escudo e cores --}}
@php
    $defaults = config('meutime.default_colors');
    $colors = [
        'primary_color' => ['Cor principal', old('primary_color', $team->primary_color ?? $defaults['primary'])],
        'secondary_color' => ['Segunda cor', old('secondary_color', $team->secondary_color ?? $defaults['secondary'])],
        'tertiary_color' => ['Terceira cor', old('tertiary_color', $team->tertiary_color ?? $defaults['dark'])],
    ];
    $shieldUrl = $team->shield_path ? asset(config('meutime.shield.directory').'/'.$team->shield_path) : null;
@endphp

<div class="mb-3">
    <label class="form-label" for="name">Nome do time</label>
    <input id="name" name="name" value="{{ old('name', $team->name) }}" maxlength="80" data-team-name
        class="form-control @error('name') is-invalid @enderror" required>
    @error('name')
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>

<div class="mb-4">
    <label class="form-label" for="reference">Referência <span class="text-muted">(opcional)</span></label>
    <input id="reference" name="reference" value="{{ old('reference', $team->reference) }}" maxlength="80"
        class="form-control @error('reference') is-invalid @enderror" placeholder="Ex.: bairro, cidade ou nome do dono">
    @error('reference')
        <div class="invalid-feedback">{{ $message }}</div>
    @else
        <div class="form-text">Aparece ao lado do nome para diferenciar times com o mesmo nome. Ex.: Juventude · Bairro Ipiranga.</div>
    @enderror
</div>

<div class="d-flex gap-4 align-items-start flex-wrap">
    <div>
        <label class="form-label d-block" for="shield">Escudo <span class="text-muted">(opcional)</span></label>
        <div class="shield-preview" data-shield-preview data-shield-url="{{ $shieldUrl }}" aria-live="polite"></div>
        <input type="file" id="shield" name="shield" accept="image/png,image/jpeg,image/webp" data-shield-input
            class="form-control form-control-sm mt-2 @error('shield') is-invalid @enderror" style="width: 220px">
        @error('shield')
            <div class="invalid-feedback">{{ $message }}</div>
        @else
            <div class="form-text" style="max-width: 220px">PNG, JPG ou WebP até 2 MB. O sistema ajusta o tamanho.</div>
        @enderror
        @if ($shieldUrl)
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" id="remove_shield" name="remove_shield" value="1" data-shield-remove @checked(old('remove_shield'))>
                <label class="form-check-label small" for="remove_shield">Remover escudo e usar o gerado</label>
            </div>
        @endif
    </div>

    <div class="color-pick">
        <span class="form-label d-block">Cores do time</span>
        <div class="d-flex gap-2">
            @foreach ($colors as $field => [$label, $value])
                <input type="color" id="{{ $field }}" name="{{ $field }}" value="{{ $value }}" data-team-color
                    aria-label="{{ $label }}" title="{{ $label }}" class="@error($field) is-invalid @enderror">
            @endforeach
        </div>
        @if ($errors->hasAny(array_keys($colors)))
            <div class="invalid-feedback d-block">Escolha cores válidas.</div>
        @endif
        <div class="form-text">Viram o tema da página pública.</div>
        <div class="mt-3 rounded p-3 text-white team-theme-preview" data-theme-preview style="width: 220px">
            <small class="opacity-75">Prévia</small>
            <div class="fw-bold" data-theme-name>{{ old('name', $team->name) }}</div>
        </div>
    </div>
</div>
