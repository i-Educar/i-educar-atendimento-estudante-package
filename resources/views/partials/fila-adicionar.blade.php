<div class="fila-passos" aria-hidden="true">
    <div class="fila-passo"><span class="n">1</span><span><strong>Estudante</strong><small>Quem será atendido</small></span></div>
    <div class="fila-passo"><span class="n">2</span><span><strong>Motivo</strong><small>Demanda do cuidado</small></span></div>
    <div class="fila-passo"><span class="n">3</span><span><strong>Severidade</strong><small>Define a ordem</small></span></div>
</div>

<form class="form-grid" method="post" action="{{ url('/atendimento-estudante/fila') }}">
    @csrf
    @if(!empty($alunos))
        <label class="col-wide">1 · Estudante{{ !empty($escopoEscola) ? ' da escola' : ' (rede)' }}
            <select name="aluno_id" required onchange="this.form.aluno.value = this.options[this.selectedIndex].text">
                <option value="0">— selecionar estudante —</option>
                @foreach($alunos as $a)
                    <option value="{{ $a['id'] }}">{{ $a['nome'] }}</option>
                @endforeach
            </select>
        </label>
        <input type="hidden" name="aluno" value="">
    @elseif(!empty($escopoEscola))
        <p class="col-wide" style="color:var(--suave);margin:0">Nenhum aluno ativo encontrado nesta escola.</p>
        <input type="hidden" name="aluno" value="">
        <input type="hidden" name="aluno_id" value="0">
    @else
        <label class="col-wide">1 · Estudante (nome)
            <input name="aluno" required placeholder="Ex.: João Pedro">
        </label>
        <input type="hidden" name="aluno_id" value="0">
    @endif

    <label class="col-wide">2 · Motivo / demanda
        <input name="motivo" required placeholder="Ex.: Acolhimento, mediação familiar, busca ativa…">
    </label>

    <div class="col-wide">
        <p style="margin:0 0 8px;font-size:.75rem;font-weight:700;color:var(--suave)">3 · Severidade (mais alta entra primeiro)</p>
        <div class="fila-severidade" role="radiogroup" aria-label="Severidade">
            @foreach($prioridades as $nivel => $rotulo)
                @php $tom = \iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento::tomPrioridade((int) $nivel); @endphp
                <label class="fila-sev" data-tom="{{ $tom }}">
                    <input type="radio" name="prioridade" value="{{ $nivel }}" @checked((int) $nivel === 3) required>
                    <strong>P{{ $nivel }}</strong>
                    <small>{{ $rotulo }}</small>
                </label>
            @endforeach
        </div>
    </div>

    <div class="acoes">
        <button class="botao" type="submit"><i class="fa fa-plus"></i> Entrar na fila</button>
    </div>
</form>
