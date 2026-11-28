<form class="fila-filtros" method="get" action="{{ url('/atendimento-estudante/fila') }}">
    <label>Buscar estudante ou motivo
        <input type="search" name="q" value="{{ $filtros['q'] ?? '' }}" placeholder="Nome, motivo…">
    </label>
    <label>Severidade
        <select name="prioridade">
            <option value="0">Todas</option>
            @foreach($prioridades as $nivel => $rotulo)
                <option value="{{ $nivel }}" @selected((int)($filtros['prioridade'] ?? 0) === (int) $nivel)>P{{ $nivel }} — {{ $rotulo }}</option>
            @endforeach
        </select>
    </label>
    <label>Mínimo
        <select name="min_prioridade">
            <option value="0">Sem mínimo</option>
            <option value="3" @selected((int)($filtros['min_prioridade'] ?? 0) === 3)>P3+</option>
            <option value="4" @selected((int)($filtros['min_prioridade'] ?? 0) === 4)>P4+</option>
            <option value="5" @selected((int)($filtros['min_prioridade'] ?? 0) === 5)>Só P5</option>
        </select>
    </label>
    <label>Origem
        <select name="origem">
            <option value="">Todas</option>
            <option value="fila" @selected(($filtros['origem'] ?? '') === 'fila')>Fila espontânea</option>
            <option value="busca_ativa" @selected(($filtros['origem'] ?? '') === 'busca_ativa')>Busca ativa</option>
        </select>
    </label>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button class="botao" type="submit"><i class="fa fa-filter"></i> Filtrar</button>
        @if(!empty($filtroAtivo))
            <a class="botao claro" href="{{ url('/atendimento-estudante/fila') }}">Limpar</a>
        @endif
    </div>
</form>
