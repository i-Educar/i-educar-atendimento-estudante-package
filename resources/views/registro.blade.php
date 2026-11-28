@extends('atendimento::layout')
@section('titulo', 'Registrar atendimento')
@section('migalha', 'Registrar')
@section('icone-tela', 'fa-file-text-o')
@section('titulo-tela', 'Registrar atendimento')
@section('lead')
    Informe o que foi feito, participantes e detalhes — ao gravar a partir da agenda ou fila, o atendimento fica finalizado
@endsection
@section('acoes-topo')
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/agenda') }}" title="Agenda" aria-label="Agenda"><i aria-hidden="true" class="fa fa-calendar"></i></a>
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/historico') }}" title="Histórico" aria-label="Histórico"><i aria-hidden="true" class="fa fa-search"></i></a>
@endsection

@section('conteudo')
@php
    $prefill = $prefill ?? ['aluno_id'=>0,'aluno'=>'','motivo'=>'','fila_id'=>0,'agenda_id'=>0,'alerta_id'=>0];
    $pode = !empty($podeRegistrar);
@endphp

@includeIf('busca-ativa::partials.espelho-chamada', ['espelho' => $espelho ?? null])

    @if(!$pode)
        <p class="flash erro">Seu usuário não está na <a href="{{ url('/atendimento-estudante/equipe') }}">equipe autorizada</a>. Peça inclusão a um gestor.</p>
    @else
        <div class="bloco">
            <h2><i class="fa fa-plus"></i> Novo registro</h2>
            @if(!empty($membro))
                <p style="margin:0 0 10px;color:var(--suave)">Atendente: <strong>{{ $membro['nome'] }}</strong> · {{ $membro['papel_rotulo'] }}</p>
            @endif
            @if(!empty($prefill['agenda_id']))
                <p class="flash ok">Origem: agenda #{{ $prefill['agenda_id'] }} — ao gravar, a agenda e o atendimento serão finalizados.</p>
            @elseif(!empty($prefill['fila_id']))
                <p class="flash ok">Origem: fila #{{ $prefill['fila_id'] }} — ao gravar, o item da fila é marcado como atendido.</p>
            @endif
            <form class="form-grid" method="post" action="{{ url('/atendimento-estudante/registro') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="fila_id" value="{{ $prefill['fila_id'] }}">
                <input type="hidden" name="agenda_id" value="{{ $prefill['agenda_id'] }}">
                <input type="hidden" name="alerta_id" value="{{ $prefill['alerta_id'] ?? 0 }}">
                @if(!empty($escopoEscola))
                    @include('buriti-ui::select-busca', [
                        'campo' => 'aluno_id',
                        'rotulo' => 'Estudante da escola',
                        'icone' => 'fa-graduation-cap',
                        'opcoes' => collect($alunos ?? [])->map(fn ($a) => ['id' => $a['id'], 'nome' => $a['nome']])->all(),
                        'selecionado' => $prefill['aluno_id'] ?? null,
                        'placeholder' => 'Digite o nome do estudante…',
                        'obrigatorio' => true,
                        'onchange' => "var o=this.options[this.selectedIndex]; this.form.aluno.value=o.text;",
                    ])
                    <input type="hidden" name="aluno" value="{{ $prefill['aluno'] }}">
                @else
                    <label>Estudante
                        <input name="aluno" required list="atd-alunos-reg" value="{{ $prefill['aluno'] }}" placeholder="Nome do estudante">
                        <datalist id="atd-alunos-reg">
                            @foreach(($alunos ?? []) as $a)
                                <option value="{{ $a['nome'] }}"></option>
                            @endforeach
                        </datalist>
                    </label>
                    <input type="hidden" name="aluno_id" value="{{ $prefill['aluno_id'] }}">
                @endif
                <label>Tipo de atendimento
                    <select name="tipo">
                        @foreach(($tipos ?? []) as $k => $rotulo)
                            <option value="{{ $k }}" @selected($prefill['motivo'] !== '' && str_contains(mb_strtolower($prefill['motivo']), mb_strtolower($rotulo)))>{{ $rotulo }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Motivo / demanda <input name="motivo" value="{{ $prefill['motivo'] }}" placeholder="Breve descrição"></label>
                @if(empty($prefill['agenda_id']) && empty($prefill['fila_id']))
                    <label>Situação
                        <select name="status">
                            <option value="finalizado">Finalizado</option>
                            <option value="em_andamento">Em andamento</option>
                        </select>
                    </label>
                @else
                    <input type="hidden" name="status" value="finalizado">
                @endif
                <label class="col-wide">O que foi feito (detalhes) <textarea name="detalhes" required placeholder="Conduta, acordos, observação, retorno..."></textarea></label>

                <div class="col-wide" style="border:1px solid var(--linha,#c9d6df);border-radius:12px;padding:12px 14px;background:linear-gradient(180deg,#f7fafb,#fff)">
                    <p style="margin:0 0 10px;font-weight:800"><i class="fa fa-users"></i> Acompanhante / família presente</p>
                    <div class="form-grid" style="margin:0">
                        <label>Nome completo <input name="acompanhante_nome" placeholder="Nome de quem veio ao atendimento" autocomplete="name"></label>
                        <label>Documento (CPF ou RG) <input name="acompanhante_documento" placeholder="Somente números ou com pontuação" autocomplete="off"></label>
                        <label>Grau de parentesco com a criança
                            <select name="acompanhante_parentesco">
                                <option value="">— Selecione —</option>
                                @foreach(($parentescos ?? []) as $grau)
                                    <option value="{{ $grau }}">{{ ucfirst($grau) }}</option>
                                @endforeach
                            </select>
                        </label>
                    </div>
                    <p style="margin:8px 0 0;color:var(--suave);font-size:.78rem">Obrigatório informar o parentesco quando houver nome do acompanhante.</p>
                </div>

                @include('buriti-ui::select-multi', [
                    'campo' => 'participantes_equipe[]',
                    'rotulo' => 'Quem da equipe participou',
                    'icone' => 'fa-users',
                    'opcoes' => collect($equipe ?? [])->map(fn ($m) => [
                        'id' => $m['user_id'],
                        'nome' => $m['nome'],
                        'meta' => $m['papel_rotulo'] ?? '',
                    ])->all(),
                    'selecionados' => [],
                    'placeholder' => 'Buscar profissional…',
                    'tamanho' => 5,
                ])
                <label class="col-wide">Outros participantes <input name="participantes_texto" placeholder="Nomes separados por vírgula (família, rede…)"></label>
                <label class="col-wide">Encaminhamento (opcional) <input name="encaminhamento" placeholder="Rede de apoio, CAPS, conselho tutelar…"></label>
                @include('buriti-ui::campo-anexo', [
                    'campo' => 'anexo',
                    'rotulo' => 'Anexar PDF ou foto (opcional)',
                    'tituloAcao' => 'Soltar o arquivo aqui',
                    'ajuda' => 'Laudo, receita ou foto — como anexar no WhatsApp.',
                    'accept' => 'application/pdf,.pdf,image/jpeg,image/png,.jpg,.jpeg,.png',
                    'icone' => 'fa-camera',
                ])
                <div class="acoes"><button class="botao" type="submit"><i class="fa fa-check"></i> Registrar e finalizar</button></div>
            </form>
        </div>
    @endif

    <div class="bloco">
        <p style="margin:0;color:var(--suave)">Para consultar atendimentos anteriores, use o <a href="{{ url('/atendimento-estudante/historico') }}">histórico por aluno ou atendente</a>.</p>
    </div>
@endsection
