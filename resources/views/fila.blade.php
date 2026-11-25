@extends('atendimento::layout')
@section('titulo', 'Fila')
@section('migalha', 'Fila')
@section('icone-tela', 'fa-users')
@section('titulo-tela', 'Fila de espera')
@section('lead')
    Prioridade → atendimento → registro do cuidado
@endsection
@section('acoes-topo')
    <a class="botao claro" href="{{ url('/atendimento-estudante/registro') }}"><i class="fa fa-file-text-o"></i> Registros</a>
@endsection

@section('conteudo')

    <div class="bloco">
        <h2><i class="fa fa-plus"></i> Adicionar à fila</h2>
        <form class="form-grid" method="post" action="{{ url('/atendimento-estudante/fila') }}">
            @csrf
            @if(!empty($alunos))
                <label class="col-wide">Aluno{{ !empty($escopoEscola) ? ' da escola' : ' (rede)' }}
                    <select name="aluno_id" @if(!empty($escopoEscola)) required @endif onchange="this.form.aluno.value = this.options[this.selectedIndex].text">
                        <option value="0">— selecionar aluno —</option>
                        @foreach($alunos as $a)
                            <option value="{{ $a['id'] }}">{{ $a['nome'] }}</option>
                        @endforeach
                    </select>
                </label>
            @elseif(!empty($escopoEscola))
                <p class="col-wide" style="color:var(--suave);margin:0">Nenhum aluno ativo encontrado nesta escola.</p>
            @endif
            @if(empty($escopoEscola))
                <label class="col-wide">Aluno (nome) <input name="aluno" placeholder="Ex.: João Pedro"></label>
            @else
                <input type="hidden" name="aluno" value="">
            @endif
            <label>Motivo <input name="motivo" required placeholder="Ex.: Acolhimento"></label>
            <label>Prioridade
                <select name="prioridade" required>
                    <option value="1">1 — Baixa</option>
                    <option value="2" selected>2 — Média</option>
                    <option value="3">3 — Alta</option>
                </select>
            </label>
            <div class="acoes"><button class="botao" type="submit"><i class="fa fa-save"></i> Entrar na fila</button></div>
        </form>
    </div>

    <div class="bloco">
        <h2><i class="fa fa-list-ol"></i> Ordem de atendimento</h2>
        @if(!empty($fila))
            <div class="card-grid">
                @foreach($fila as $i => $item)
                    <article class="card" style="animation-delay: {{ $i * 0.04 }}s">
                        <header>
                            <span class="ico"><i class="fa fa-users"></i></span>
                            <div>
                                <h3>{{ $i + 1 }}º · {{ $item['aluno'] }}</h3>
                                <p class="meta">{{ $item['motivo'] }} · {{ $item['criado_em'] }}</p>
                            </div>
                        </header>
                        <span class="badge {{ $item['prioridade'] >= 3 ? 'fail' : ($item['prioridade'] === 2 ? 'warn' : 'ok') }}">P{{ $item['prioridade'] }}</span>
                        @if(!empty($podeRegistrar))
                            <p style="margin:10px 0 0">
                                <form method="post" action="{{ url('/atendimento-estudante/fila/'.$item['id'].'/atender') }}">
                                    @csrf
                                    <button class="botao" type="submit"><i class="fa fa-handshake-o"></i> Atender</button>
                                </form>
                            </p>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <p style="color:var(--suave);margin:0">Fila vazia no momento.</p>
        @endif
    </div>
@endsection
