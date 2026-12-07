{{-- Cadastro rápido de adversário (RN-T03 e T04): mostra parecidos antes de criar; usado em Adversários e na partida --}}
<div class="modal fade" id="team-quick-create" tabindex="-1" aria-labelledby="team-quick-create-title" aria-hidden="true"
    data-check-url="{{ route('admin.teams.check') }}" data-store-url="{{ route('admin.teams.store') }}">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" novalidate data-quick-create-form>
            <div class="modal-header">
                <h5 class="modal-title" id="team-quick-create-title">Cadastrar adversário</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="quick-name">Nome do time</label>
                    <input id="quick-name" name="name" maxlength="80" required autocomplete="off" class="form-control" data-quick-field="name">
                    <div class="invalid-feedback" data-quick-error="name"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="quick-reference">Referência <span class="text-muted" data-reference-label>(opcional)</span></label>
                    <input id="quick-reference" name="reference" maxlength="80" autocomplete="off" class="form-control" data-quick-field="reference"
                        placeholder="Ex.: bairro, cidade ou nome do dono">
                    <div class="invalid-feedback" data-quick-error="reference"></div>
                    <div class="form-text" data-reference-help>Ajuda a diferenciar times com o mesmo nome. Ex.: Juventude · Bairro Ipiranga.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="quick-shield">Escudo <span class="text-muted">(opcional)</span></label>
                    <input type="file" id="quick-shield" name="shield" accept="image/png,image/jpeg,image/webp" class="form-control" data-quick-field="shield">
                    <div class="invalid-feedback" data-quick-error="shield"></div>
                    <div class="form-text">PNG, JPG ou WebP até 2 MB. Sem escudo, o sistema gera um com as iniciais.</div>
                </div>

                {{-- Parecidos: sem moderação, o usuário decide se é um deles --}}
                <div class="similar" data-similar hidden>
                    <div class="fw-semibold mb-2"><i class="bx bx-help-circle text-warning"></i> Encontramos times parecidos. É algum destes?</div>
                    <div data-similar-list></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary" data-quick-submit>Criar novo time</button>
            </div>
        </form>
    </div>
</div>
