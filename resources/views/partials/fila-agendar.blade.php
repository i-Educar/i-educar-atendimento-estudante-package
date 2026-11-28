<form method="post" action="{{ url('/atendimento-estudante/fila/0/agendar') }}" class="cfg-form" id="form-agendar-fila">
    @csrf
    <p style="margin:0 0 10px;color:var(--suave);font-size:.86rem;line-height:1.45">
        O estudante sai da fila e passa a constar na <strong>Agenda</strong> no dia/hora informados.
    </p>
    <div style="display:grid;gap:10px">
        <label style="display:grid;gap:4px;font-size:.8rem;font-weight:700;color:var(--suave)">
            Estudante
            <input type="text" id="agendar-aluno-exibir" readonly
                   style="min-height:38px;padding:8px 10px;border:1px solid var(--linha);border-radius:10px;background:var(--clara,#f3f6f8);font:inherit;color:var(--tinta)">
        </label>
        <label style="display:grid;gap:4px;font-size:.8rem;font-weight:700;color:var(--suave)">
            Motivo
            <input type="text" name="motivo" id="agendar-motivo" maxlength="180"
                   style="min-height:38px;padding:8px 10px;border:1px solid var(--linha);border-radius:10px;font:inherit;background:#fff">
        </label>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
            <label style="display:grid;gap:4px;font-size:.8rem;font-weight:700;color:var(--suave)">
                Data
                <input type="date" name="data" id="agendar-data" required
                       value="{{ date('Y-m-d') }}"
                       style="min-height:38px;padding:8px 10px;border:1px solid var(--linha);border-radius:10px;font:inherit;background:#fff">
            </label>
            <label style="display:grid;gap:4px;font-size:.8rem;font-weight:700;color:var(--suave)">
                Horário
                <input type="time" name="horario" id="agendar-horario" required value="09:00" step="300"
                       style="min-height:38px;padding:8px 10px;border:1px solid var(--linha);border-radius:10px;font:inherit;background:#fff">
            </label>
        </div>
        <label style="display:grid;gap:4px;font-size:.8rem;font-weight:700;color:var(--suave)">
            Sala / local (opcional)
            <input type="text" name="sala" id="agendar-sala" maxlength="80" placeholder="Ex.: Sala 2 / SME"
                   style="min-height:38px;padding:8px 10px;border:1px solid var(--linha);border-radius:10px;font:inherit;background:#fff">
        </label>
        <label style="display:flex;gap:8px;align-items:center;font-weight:700;color:var(--tinta)">
            <input type="checkbox" name="confirmado" value="1" checked>
            Confirmar com a família / responsável
        </label>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end;margin-top:14px">
        <button type="button" class="botao claro" data-buriti-fechar>Cancelar</button>
        <button class="botao" type="submit"><i class="fa fa-calendar-plus-o"></i> Confirmar agendamento</button>
    </div>
</form>
