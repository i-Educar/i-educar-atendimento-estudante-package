@extends('atendimento::layout')
@php
    $p = $registro['payload'] ?? [];
    $status = (string) ($p['status'] ?? 'finalizado');
    $titulo = '#'.($registro['id'] ?? '').' · '.($p['aluno'] ?? $registro['titulo'] ?? 'Atendimento');
@endphp
@section('titulo', 'Atendimento '.$titulo)
@section('migalha', 'Registro')
@section('icone-tela', 'fa-file-text-o')
@section('titulo-tela', $titulo)
@section('lead')
    Ficha do atendimento — anexos e devolutiva à escola como numa conversa.
@endsection
@section('acoes-topo')
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/historico') }}" title="Histórico" aria-label="Histórico"><i aria-hidden="true" class="fa fa-search"></i></a>
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/agenda') }}" title="Agenda" aria-label="Agenda"><i aria-hidden="true" class="fa fa-calendar"></i></a>
@endsection

@section('conteudo')
    @includeIf('busca-ativa::partials.espelho-chamada', ['espelho' => $espelho ?? null])

    <div class="bloco">
        <p>
            <span class="badge {{ $status === 'em_andamento' ? 'warn' : 'ok' }}">
                {{ match($status) {
                    'em_andamento' => 'Em andamento',
                    'encaminhado' => 'Encaminhado',
                    'encerrado', 'finalizado' => 'Finalizado',
                    default => $status,
                } }}
            </span>
        </p>
        <dl class="form-grid" style="margin-top:12px">
            <div><strong>Quando</strong><br>{{ $registro['created_at'] ?? ($p['quando'] ?? '—') }}</div>
            <div><strong>Tipo</strong><br>{{ $p['tipo'] ?? '—' }}</div>
            <div><strong>Motivo</strong><br>{{ $p['motivo'] ?? '—' }}</div>
            <div><strong>Atendente</strong><br>{{ $p['atendente'] ?? '—' }}@if(!empty($p['papel'])) · {{ $p['papel'] }}@endif</div>
            <div class="col-wide"><strong>O que foi feito</strong><br>{{ $p['detalhes'] ?? $p['desfecho'] ?? '—' }}</div>
            @if(!empty($p['acompanhante']) && (trim((string)($p['acompanhante']['nome'] ?? '')) !== '' || trim((string)($p['acompanhante']['documento'] ?? '')) !== ''))
                <div class="col-wide"><strong>Acompanhante / família</strong><br>
                    {{ $p['acompanhante']['nome'] ?? '—' }}
                    @if(!empty($p['acompanhante']['documento']))
                        · Doc. {{ $p['acompanhante']['documento'] }}
                    @endif
                    @if(!empty($p['acompanhante']['parentesco']))
                        · {{ ucfirst($p['acompanhante']['parentesco']) }} da criança
                    @endif
                </div>
            @endif
            @if(!empty($p['encaminhamento']))
                <div class="col-wide"><strong>Encaminhamento</strong><br>{{ $p['encaminhamento'] }}</div>
            @endif
            @if(!empty($p['participantes']))
                <div class="col-wide"><strong>Participantes</strong><br>
                    @foreach($p['participantes'] as $part)
                        {{ $part['nome'] ?? '' }}@if(!empty($part['papel'])) ({{ $part['papel'] }})@endif@if(!$loop->last), @endif
                    @endforeach
                </div>
            @endif
            @if(!empty($p['agenda_id']))
                <div><strong>Agenda origem</strong><br>#{{ $p['agenda_id'] }}</div>
            @endif
            @if(!empty($p['fila_id']))
                <div><strong>Fila origem</strong><br>#{{ $p['fila_id'] }}</div>
            @endif
            @if(!empty($p['finalizado_em']))
                <div><strong>Finalizado em</strong><br>{{ $p['finalizado_em'] }}</div>
            @endif
            @if(!empty($p['devolutiva_escola']))
                <div class="col-wide"><strong>Devolutiva à escola</strong><br>{{ $p['devolutiva_escola'] }}
                    @if(!empty($p['devolutiva_em']))
                        <div style="color:var(--suave);font-size:.85rem;margin-top:4px">{{ $p['devolutiva_em'] }} · {{ $p['devolutiva_por'] ?? '' }}</div>
                    @endif
                </div>
            @endif
        </dl>

        @if(!empty($p['anexos']))
            <p style="margin:14px 0 6px;font-weight:800"><i class="fa fa-paperclip"></i> Papéis e fotos anexados</p>
            <ul class="buriti-anexo-lista">
                @foreach($p['anexos'] as $i => $a)
                    <li>
                        <a href="{{ url('/atendimento-estudante/registro/'.$registro['id'].'/anexo/'.$i) }}">
                            <i class="fa fa-file-o"></i> {{ $a['nome'] ?? ('Anexo '.($i+1)) }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if(!empty($podeRegistrar) || !empty($p['devolutiva_escola']))
        <div class="bloco" style="padding:0;overflow:hidden">
            <div class="buriti-chat">
                <div class="buriti-chat-topo">
                    <span class="avatar"><i class="fa fa-comments"></i></span>
                    <div>
                        <strong>Devolutiva à escola</strong>
                        <small>Mensagem para a unidade — no estilo WhatsApp</small>
                    </div>
                </div>
                <div class="buriti-chat-fios">
                    @if(!empty($p['devolutiva_escola']))
                        <div class="buriti-balao eu">
                            <span class="selo">Mensagem enviada</span>
                            <span class="quem">{{ $p['devolutiva_por'] ?? 'Equipe' }}</span>
                            <p class="texto">{{ $p['devolutiva_escola'] }}</p>
                            <span class="quando">{{ $p['devolutiva_em'] ?? '' }}</span>
                        </div>
                    @else
                        <div class="buriti-chat-vazio">Ainda não há devolutiva registrada para a escola.</div>
                    @endif
                </div>
                @if(!empty($podeRegistrar))
                    <form class="buriti-chat-composer" method="post" action="{{ url('/atendimento-estudante/registro/'.$registro['id'].'/devolutiva') }}">
                        @csrf
                        <div>
                            <textarea name="devolutiva_escola" required placeholder="Escreva a resposta para a escola…" rows="3">{{ $p['devolutiva_escola'] ?? '' }}</textarea>
                        </div>
                        <div class="composer-acoes">
                            <button class="botao-enviar" type="submit" title="Enviar"><i class="fa fa-paper-plane"></i></button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    @if($status === 'em_andamento' && !empty($podeRegistrar))
        <div class="bloco">
            <form method="post" action="{{ url('/atendimento-estudante/registro/'.$registro['id'].'/finalizar') }}" class="form-grid">
                @csrf
                <label class="col-wide">Complemento ao finalizar <textarea name="complemento" placeholder="Opcional"></textarea></label>
                <div class="acoes"><button class="botao" type="submit"><i class="fa fa-check"></i> Marcar como finalizado</button></div>
            </form>
        </div>
    @endif

    @if(!empty($podeRegistrar))
        <div class="bloco">
            <h2><i class="fa fa-paperclip"></i> Anexar documento ou foto</h2>
            <form method="post" action="{{ url('/atendimento-estudante/registro/'.$registro['id'].'/anexo') }}" enctype="multipart/form-data" class="form-grid">
                @csrf
                @include('buriti-ui::campo-anexo', [
                    'campo' => 'anexo',
                    'rotulo' => 'Laudo, receita ou foto',
                    'tituloAcao' => 'Soltar o arquivo aqui',
                    'ajuda' => 'Toque para escolher no celular ou arraste do computador.',
                    'accept' => 'application/pdf,.pdf,image/jpeg,image/png,.jpg,.jpeg,.png',
                    'obrigatorio' => true,
                    'icone' => 'fa-camera',
                ])
                <div class="acoes"><button class="botao claro" type="submit"><i class="fa fa-paperclip"></i> Anexar</button></div>
            </form>
        </div>
    @endif
@endsection
