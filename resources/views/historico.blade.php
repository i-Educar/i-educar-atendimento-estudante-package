@extends('atendimento::layout')
@section('titulo', 'Histórico de atendimentos')
@section('migalha', 'Histórico')
@section('icone-tela', 'fa-search')
@section('titulo-tela', 'Histórico de atendimentos')
@section('lead')
    Encontre atendimentos pelo estudante ou pela pessoa da equipe que registrou o atendimento.
@endsection
@section('acoes-topo')
    @include('exportacao::partials.botoes-exportar', [
        'action' => url('/atendimento-estudante/historico/exportar'),
        'formatos' => ['pdf', 'xlsx', 'csv'],
        'opcoes' => [
            ['value' => 'historico', 'label' => 'Histórico filtrado'],
        ],
        'campoExtra' => [
            'aluno' => ($filtros['aluno'] ?? ''),
            'atendente' => ($filtros['atendente'] ?? ''),
            'aluno_id' => ($filtros['aluno_id'] ?? ''),
            'atendente_id' => ($filtros['atendente_id'] ?? ''),
        ],
        'tituloModal' => 'Download — Atendimentos',
    ])
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/agenda') }}" title="Agenda" aria-label="Agenda"><i aria-hidden="true" class="fa fa-calendar"></i></a>
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/registro') }}" title="Registrar" aria-label="Registrar"><i aria-hidden="true" class="fa fa-plus"></i></a>
@endsection

@section('conteudo')
@php $f = $filtros ?? ['aluno'=>'','atendente'=>'','aluno_id'=>0,'atendente_id'=>0]; @endphp

    <div class="buriti-filtro-bloco">
        <h2><i class="fa fa-filter"></i> Filtros</h2>
        <form class="buriti-filtro" method="get" action="{{ url('/atendimento-estudante/historico') }}">
            @if(!empty($escopoEscola) && !empty($alunos))
                @include('buriti-ui::select-busca', [
                    'campo' => 'aluno_id',
                    'rotulo' => 'Estudante',
                    'icone' => 'fa-graduation-cap',
                    'opcoes' => collect($alunos)->map(fn ($a) => ['id' => $a['id'], 'nome' => $a['nome']])->all(),
                    'selecionado' => $f['aluno_id'] ?? 0,
                    'vazio' => 'Todos',
                    'compacto' => true,
                ])
            @else
                <label>Estudante
                    <input name="aluno" value="{{ $f['aluno'] ?? '' }}" placeholder="Parte do nome">
                </label>
            @endif
            @if(!empty($equipe))
                @include('buriti-ui::select-busca', [
                    'campo' => 'atendente_id',
                    'rotulo' => 'Quem atendeu',
                    'icone' => 'fa-users',
                    'opcoes' => collect($equipe)->map(fn ($m) => [
                        'id' => $m['user_id'],
                        'nome' => $m['nome'],
                        'meta' => $m['papel_rotulo'] ?? ($m['papel'] ?? ''),
                    ])->all(),
                    'selecionado' => ($f['atendente_id'] ?? 0) ?: null,
                    'vazio' => 'Toda a equipe',
                    'compacto' => true,
                ])
            @else
                <label>Quem atendeu
                    <input name="atendente" value="{{ $f['atendente'] ?? '' }}" placeholder="Nome">
                </label>
            @endif
            <div class="acoes">
                <button class="botao" type="submit"><i class="fa fa-search"></i> Buscar</button>
                <a class="botao claro" href="{{ url('/atendimento-estudante/historico') }}">Limpar</a>
            </div>
        </form>
    </div>


    <div class="bloco">
        <h2><i class="fa fa-history"></i> Resultados ({{ count($linhas ?? []) }})</h2>
        @if(!empty($linhas))
            <div class="card-grid">
                @foreach($linhas as $i => $l)
                    <article class="card" style="animation-delay: {{ $i * 0.04 }}s">
                        <header>
                            <span class="ico"><i class="fa fa-file-text-o"></i></span>
                            <div>
                                <h3>{{ $l['titulo'] ?? ('Item '.($i+1)) }}</h3>
                                <p class="meta">{{ $l['meta'] ?? '' }}</p>
                            </div>
                        </header>
                        @if(!empty($l['badge']))
                            <span class="badge {{ $l['badge_tom'] ?? 'ok' }}">{{ $l['badge'] }}</span>
                        @endif
                        <p style="margin:8px 0 0;color:var(--suave)">{{ $l['corpo'] ?? '' }}</p>
                        @if(!empty($l['participantes']))
                            <p style="margin:6px 0 0;font-size:.9rem;color:var(--suave)"><i class="fa fa-users"></i> {{ $l['participantes'] }}</p>
                        @endif
                        @if(!empty($l['id']))
                            <div class="acoes" style="margin-top:10px">
                                <a class="botao claro" href="{{ url('/atendimento-estudante/registro/'.$l['id']) }}"><i class="fa fa-eye"></i> Detalhe</a>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        @else
            <p style="color:var(--suave);margin:0">Nenhum atendimento encontrado com esses filtros.</p>
        @endif
    </div>
@endsection
