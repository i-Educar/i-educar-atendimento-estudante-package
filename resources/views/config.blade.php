@extends('atendimento::layout')
@section('titulo', 'Configuração')
@section('migalha', 'Configuração')
@section('icone-tela', 'fa-sliders')
@section('titulo-tela', 'Configuração do atendimento')
@section('lead')
    Parâmetros de fluxo educacional — limiares, anexos e integração com o núcleo
@endsection
@section('acoes-topo')
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/equipe') }}" title="Equipe" aria-label="Equipe"><i aria-hidden="true" class="fa fa-users"></i></a>
@endsection

@section('conteudo')
    <div class="bloco">
        <h2><i class="fa fa-cog"></i> Parâmetros ativos</h2>
        <dl class="form-grid">
            <div><strong>Limite de ausências (alerta ao gestor)</strong><br>{{ $params['limite_ausencias_alerta'] ?? 3 }}</div>
            <div><strong>Máx. atendimentos contínuos por ciclo</strong><br>{{ $params['max_atendimentos_continuos'] ?? 12 }}</div>
            <div><strong>Tamanho máx. de anexo (KB)</strong><br>{{ $params['anexo_max_kb'] ?? 5120 }}</div>
            <div><strong>Alunos do núcleo i-Educar</strong><br>{{ !empty($params['usar_alunos_nucleo']) ? 'Sim' : 'Não' }}</div>
        </dl>
        <p style="margin:12px 0 0;color:var(--suave);font-size:.85rem">
            Ajuste via <code>.env</code>: <code>ATENDIMENTO_LIMITE_AUSENCIAS</code>,
            <code>ATENDIMENTO_MAX_CONTINUOS</code>, <code>ATENDIMENTO_ANEXO_MAX_KB</code>,
            <code>ATENDIMENTO_USAR_ALUNOS_NUCLEO</code>. Equipe autorizada e anexos/devolutiva ficam no fluxo de registro.
        </p>
    </div>
@endsection
