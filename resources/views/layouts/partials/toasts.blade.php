{{-- Mensagens de sucesso e erro em toasts (seção 6.3.1) --}}
<div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1100">
    @if (session('success') || session('status'))
        <div class="bs-toast toast fade bg-success" role="status" aria-live="polite" data-autoshow>
            <div class="toast-header">
                <i class="bx bx-check-circle me-2"></i>
                <div class="me-auto fw-semibold">Tudo certo</div>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Fechar"></button>
            </div>
            <div class="toast-body">{{ session('success') ?? session('status') }}</div>
        </div>
    @endif
    {{-- Telas com erro ao lado do campo (seção "inline-errors") dispensam o aviso genérico de validação --}}
    @if (session('error') || ($errors->any() && ! View::hasSection('inline-errors')))
        <div class="bs-toast toast fade bg-danger" role="alert" aria-live="assertive" data-autoshow>
            <div class="toast-header">
                <i class="bx bx-error-circle me-2"></i>
                <div class="me-auto fw-semibold">Atenção</div>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Fechar"></button>
            </div>
            <div class="toast-body">{{ session('error') ?? 'Confira os campos destacados no formulário.' }}</div>
        </div>
    @endif
</div>
