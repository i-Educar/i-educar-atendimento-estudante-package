@extends('atendimento::layout')
@section('titulo', 'Início — Atendimento ao estudante')
@section('migalha', 'Início')
@section('icone-tela', 'fa-handshake-o')
@section('titulo-tela', 'Atendimento ao estudante')
@section('lead')
    Organize a fila e a agenda, registre o atendimento e consulte o histórico do estudante.
@endsection
@section('acoes-topo')
    <a class="botao" href="{{ url('/atendimento-estudante/registro') }}"><i class="fa fa-handshake-o"></i> Atender</a>
    <a class="botao claro" href="{{ url('/atendimento-estudante/fila') }}"><i class="fa fa-users"></i> Fila</a>
@endsection

@section('conteudo')
    @include('buriti-ui::painel-corpo', [
        'kpis' => $kpis ?? [],
        'atalhos' => $atalhos ?? [],
        'destaques' => $destaques ?? [],
        'analise' => $analise ?? [],
        'analiseTitulo' => $analiseTitulo ?? 'Análise',
        'resumo' => $resumo ?? null,
        'fluxoTitulo' => $fluxoTitulo ?? 'Fluxo do módulo',
    ])
@endsection
