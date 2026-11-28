@extends('atendimento::layout')
@section('titulo', 'Início — Atendimento')
@section('migalha', 'Início')
@section('icone-tela', 'fa-handshake-o')
@section('titulo-tela', 'Atendimento ao estudante')
@section('lead')
    Clique em um chamado da fila ou agenda para abrir o registro e atender.
@endsection
@section('acoes-topo')
    <a class="botao icone" href="{{ url('/atendimento-estudante/registro') }}" title="Atender" aria-label="Atender"><i aria-hidden="true" class="fa fa-handshake-o"></i></a>
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/fila') }}" title="Fila" aria-label="Fila"><i aria-hidden="true" class="fa fa-users"></i></a>
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/agenda') }}" title="Agenda" aria-label="Agenda"><i aria-hidden="true" class="fa fa-calendar"></i></a>
@endsection

@section('conteudo')
<style>
    .aten-kpi a {
        display: block; text-decoration: none; color: inherit;
        transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease;
    }
    .aten-kpi a:hover {
        transform: translateY(-2px);
        border-color: color-mix(in srgb, var(--tom) 55%, var(--linha));
        box-shadow: 0 12px 22px rgba(21,34,43,.08);
    }
    .aten-fila-lista { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
    .aten-fila-item {
        display: grid; grid-template-columns: 44px 1fr auto; gap: 12px; align-items: center;
        padding: 12px 14px; border-radius: 14px; text-decoration: none; color: var(--tinta);
        background: linear-gradient(180deg, color-mix(in srgb, var(--clara) 55%, var(--superficie, #fff)), var(--superficie, #fff));
        border: 1px solid var(--linha); cursor: pointer; position: relative; z-index: 1;
        transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease;
    }
    .aten-fila-item:hover, .aten-fila-item:focus-visible {
        transform: translateY(-2px);
        border-color: color-mix(in srgb, var(--cor) 40%, var(--linha));
        box-shadow: 0 10px 20px rgba(21,34,43,.07);
        outline: none;
    }
    .aten-fila-item .ord {
        width: 44px; height: 44px; border-radius: 12px; display: grid; place-items: center;
        background: color-mix(in srgb, var(--clara) 80%, var(--superficie, #fff)); color: var(--cor);
        font-weight: 800; font-size: .95rem;
    }
    .aten-fila-item.urgente .ord { background: var(--erro-fundo); color: var(--erro); }
    .aten-fila-item.agenda .ord { background: #e8f4f8; color: #0e7490; }
    .aten-fila-item strong { display: block; font-size: .95rem; }
    .aten-fila-item small { display: block; color: var(--suave); margin-top: 2px; font-weight: 500; font-size: .78rem; }
    .aten-fila-item .acao {
        display: inline-flex; align-items: center; gap: 6px; padding: 7px 11px; border-radius: 10px;
        background: var(--cor); color: #fff; font-size: .78rem; font-weight: 700; white-space: nowrap;
    }
    .aten-fila-item.agenda .acao { background: #0e7490; }
    .aten-vazio {
        margin: 0; padding: 18px; border-radius: 14px; text-align: center;
        background: color-mix(in srgb, var(--clara) 45%, var(--superficie, #fff)); color: var(--suave); border: 1px dashed var(--linha);
    }
    .aten-situacao a.card {
        display: block; text-decoration: none; color: inherit; cursor: pointer;
        transition: transform .15s ease, border-color .15s ease;
    }
    .aten-situacao a.card:hover {
        transform: translateY(-2px);
        border-color: color-mix(in srgb, var(--tom, var(--cor)) 45%, var(--linha));
    }
    .aten-home {
        display: grid; grid-template-columns: 1.5fr 1fr; gap: 12px; align-items: start;
    }
    @media (max-width: 960px) {
        .aten-home { grid-template-columns: 1fr; }
    }
</style>

@if(!empty($kpis))
    <div class="numeros aten-kpi">
        @foreach($kpis as $i => $kpi)
            @php
                $href = $kpi['url'] ?? null;
                $tom = $kpi['tom'] ?? 'var(--cor)';
            @endphp
            <article style="--tom: {{ $tom }}; animation-delay: {{ $i * 40 }}ms">
                @if($href)
                    <a href="{{ url($href) }}">
                        <div class="kpi-ico"><i class="fa {{ $kpi['icone'] ?? 'fa-circle-o' }}"></i></div>
                        <span>{{ $kpi['rotulo'] }}</span>
                        <strong>{{ $kpi['valor'] }}</strong>
                    </a>
                @else
                    <div class="kpi-ico"><i class="fa {{ $kpi['icone'] ?? 'fa-circle-o' }}"></i></div>
                    <span>{{ $kpi['rotulo'] }}</span>
                    <strong>{{ $kpi['valor'] }}</strong>
                @endif
            </article>
        @endforeach
    </div>
@endif

<div class="aten-home">
    <div class="bloco" style="margin:0">
        <h2 style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
            <span><i class="fa fa-list-ol" style="color:var(--destaque)"></i> Fila e agenda</span>
            <span style="display:inline-flex;gap:8px">
                <a class="botao claro" href="{{ url('/atendimento-estudante/fila') }}" style="padding:6px 10px;font-size:.78rem">
                    <i class="fa fa-users"></i> Ver fila
                </a>
                <a class="botao claro" href="{{ url('/atendimento-estudante/agenda') }}" style="padding:6px 10px;font-size:.78rem">
                    <i class="fa fa-calendar"></i> Ver agenda
                </a>
            </span>
        </h2>

        @if(!empty($chamados))
            <ul class="aten-fila-lista">
                @foreach($chamados as $c)
                    <li>
                        <a class="aten-fila-item {{ $c['classe'] ?? '' }}"
                           href="{{ url($c['url']) }}"
                           title="{{ $c['acao_rotulo'] ?? 'Abrir' }} — {{ $c['titulo'] }}">
                            <span class="ord">{{ $c['ordem'] }}</span>
                            <span>
                                <strong>{{ $c['titulo'] }}</strong>
                                <small>{{ $c['meta'] }}</small>
                            </span>
                            <span class="acao">
                                <i class="fa {{ $c['acao_icone'] ?? 'fa-arrow-right' }}"></i>
                                {{ $c['acao_rotulo'] ?? 'Abrir' }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <p class="aten-vazio">
                Nenhuma demanda na fila ou agenda neste escopo.
                <a href="{{ url('/atendimento-estudante/fila') }}" style="color:var(--cor);font-weight:700">Incluir na fila</a>
                ou
                <a href="{{ url('/atendimento-estudante/agenda') }}" style="color:var(--cor);font-weight:700">agendar</a>.
            </p>
        @endif
    </div>

    <div class="aten-situacao">
        @if(!empty($destaques))
            <div class="bloco" style="margin:0 0 12px">
                <h2><i class="fa fa-bolt" style="color:var(--ambar)"></i> Situação</h2>
                <div class="card-grid" style="grid-template-columns:1fr">
                    @foreach($destaques as $d)
                        @if(!empty($d['url']))
                            <a class="card" href="{{ url($d['url']) }}" style="--tom: {{ $d['tom'] ?? 'var(--cor)' }}">
                                <header>
                                    <span class="ico"><i class="fa {{ $d['icone'] ?? 'fa-info' }}"></i></span>
                                    <div>
                                        <h3>{{ $d['titulo'] }}</h3>
                                        <p class="meta">{{ $d['meta'] ?? '' }}</p>
                                    </div>
                                </header>
                                {{ $d['corpo'] ?? '' }}
                                @if(!empty($d['acao_rotulo']))
                                    <p style="margin:10px 0 0;font-weight:700;color:var(--cor);font-size:.82rem">
                                        <i class="fa fa-arrow-right"></i> {{ $d['acao_rotulo'] }}
                                    </p>
                                @endif
                            </a>
                        @else
                            <article class="card" style="--tom: {{ $d['tom'] ?? 'var(--cor)' }}">
                                <header>
                                    <span class="ico"><i class="fa {{ $d['icone'] ?? 'fa-info' }}"></i></span>
                                    <div>
                                        <h3>{{ $d['titulo'] }}</h3>
                                        <p class="meta">{{ $d['meta'] ?? '' }}</p>
                                    </div>
                                </header>
                                {{ $d['corpo'] ?? '' }}
                            </article>
                        @endif
                    @endforeach
                </div>
            </div>
        @endif

        @if(!empty($resumo))
            <div class="bloco" style="margin:0">
                <h2><i class="fa fa-info-circle"></i> Contexto</h2>
                <p class="painel-resumo" style="margin:0;color:var(--suave);font-size:.9rem;line-height:1.45">{!! $resumo !!}</p>
            </div>
        @endif
    </div>
</div>
@endsection
