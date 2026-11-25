@extends('atendimento::layout')
@section('titulo', 'Agenda')
@section('migalha', 'Agenda')
@section('icone-tela', 'fa-calendar')
@section('titulo-tela', 'Agenda de atendimentos')
@section('lead')
    Crie a agenda e, no horário, registre o que foi feito — o atendimento fica finalizado
@endsection
@section('acoes-topo')
    <a class="botao claro" href="{{ url('/atendimento-estudante') }}"><i class="fa fa-dashboard"></i> Painel</a>
    <a class="botao claro" href="{{ url('/atendimento-estudante/historico') }}"><i class="fa fa-search"></i> Histórico</a>
@endsection

@section('conteudo')

    <div class="bloco">
        <h2><i class="fa fa-plus"></i> Nova agenda</h2>
        <form class="form-grid" method="post" action="{{ url('/atendimento-estudante/agenda') }}">
            @csrf
            @if(!empty($escopoEscola))
                <label class="col-wide">Aluno da escola
                    <select name="aluno_id" required onchange="this.form.aluno.value = this.options[this.selectedIndex].text">
                        <option value="0">— selecionar aluno —</option>
                        @foreach(($alunos ?? []) as $a)
                            <option value="{{ $a['id'] }}">{{ $a['nome'] }}</option>
                        @endforeach
                    </select>
                </label>
                <input type="hidden" name="aluno" value="">
            @else
                <label>Aluno
                    <input name="aluno" required placeholder="Nome do estudante" list="atd-alunos">
                    <datalist id="atd-alunos">
                        @foreach(($alunos ?? []) as $a)
                            <option value="{{ $a['nome'] }}"></option>
                        @endforeach
                    </datalist>
                </label>
                <input type="hidden" name="aluno_id" value="0">
            @endif
            <label>Data <input type="date" name="data" required value="{{ $hoje ?? date('Y-m-d') }}"></label>
            <label>Horário <input name="horario" required placeholder="09:00"></label>
            <label>Sala <input name="sala" placeholder="Sala 2"></label>
            <label>Confirmado?
                <select name="confirmado"><option value="0">Não</option><option value="1">Sim</option></select>
            </label>
            <label class="col-wide">Motivo <input name="motivo" placeholder="Acolhimento / Orientação..."></label>
            <div class="acoes"><button class="botao" type="submit"><i class="fa fa-save"></i> Criar agenda</button></div>
        </form>
    </div>

    <div class="bloco">
        <h2><i class="fa fa-calendar"></i> Agendas</h2>
        @if(!empty($itens))
            <div class="card-grid">
                @foreach($itens as $i => $l)
                    <article class="card" style="animation-delay: {{ $i * 0.04 }}s">
                        <header>
                            <span class="ico"><i class="fa fa-calendar"></i></span>
                            <div>
                                <h3>{{ $l['titulo'] ?? ('Item '.($i+1)) }}</h3>
                                <p class="meta">{{ $l['meta'] ?? '' }}</p>
                            </div>
                        </header>
                        @if(!empty($l['badge']))
                            <span class="badge {{ $l['badge_tom'] ?? 'ok' }}">{{ $l['badge'] }}</span>
                        @endif
                        <p style="margin:8px 0 0;color:var(--suave)">{{ $l['corpo'] ?? '' }}</p>
                        <div class="acoes" style="margin-top:10px">
                            @if(!empty($l['pode_atender']) && !empty($podeRegistrar))
                                <form method="post" action="{{ url('/atendimento-estudante/agenda/'.$l['id'].'/atender') }}" style="display:inline">
                                    @csrf
                                    <button class="botao" type="submit"><i class="fa fa-handshake-o"></i> Atender</button>
                                </form>
                            @elseif(!empty($l['registro_id']))
                                <a class="botao claro" href="{{ url('/atendimento-estudante/registro/'.$l['registro_id']) }}"><i class="fa fa-eye"></i> Ver registro</a>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <p style="color:var(--suave);margin:0">Nenhuma agenda ainda. Crie o horário acima e depois registre o atendimento.</p>
        @endif
    </div>
@endsection
