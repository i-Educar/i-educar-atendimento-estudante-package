@extends('atendimento::layout')
@section('titulo', 'Fila')
@section('migalha', 'Fila')
@section('icone-tela', 'fa-users')
@section('titulo-tela', 'Fila de espera')
@section('lead')
    Atenda agora ou agende data/hora — o agendamento sai da fila e aparece na Agenda.
@endsection
@section('acoes-topo')
    <button type="button" class="botao primaria icone" data-buriti-modal="modal-adicionar-fila" title="Adicionar à fila" aria-label="Adicionar à fila"><i aria-hidden="true" class="fa fa-plus"></i></button>
    <button type="button" class="botao consulta icone" data-buriti-modal="modal-filtrar-fila" title="Filtrar" aria-label="Filtrar"><i aria-hidden="true" class="fa fa-filter"></i></button>
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/agenda') }}" title="Agenda" aria-label="Agenda"><i aria-hidden="true" class="fa fa-calendar"></i></a>
    <a class="botao claro icone" href="{{ url('/atendimento-estudante') }}" title="Painel" aria-label="Painel"><i aria-hidden="true" class="fa fa-th-large"></i></a>
@endsection

@section('foco')
@php
    $crit = (int) ($resumo['critica'] ?? 0);
    $urg = (int) ($resumo['urgente'] ?? 0);
    $total = (int) ($resumo['total'] ?? 0);
    $severosQtd = $crit + $urg;
@endphp
<section class="buriti-foco">
    <p class="buriti-foco-kicker">Agora</p>
    <h2 class="buriti-foco-titulo">
        @if($severosQtd > 0)
            {{ $severosQtd }} caso{{ $severosQtd === 1 ? '' : 's' }} severo{{ $severosQtd === 1 ? '' : 's' }} (P4+)
        @elseif($total > 0)
            {{ $total }} na fila — sem casos P4+
        @else
            Fila vazia
        @endif
    </h2>
    <p class="buriti-foco-texto">
        @if($total > 0)
            Atenda pelo topo da lista. Criticas: {{ $crit }} · Urgentes: {{ $urg }} · Total: {{ $total }}.
        @else
            Use <strong>Adicionar à fila</strong> para a primeira demanda espontânea.
        @endif
    </p>
</section>
@endsection

@section('conteudo')
@php
    $filtros = $filtros ?? ['q' => '', 'prioridade' => 0, 'min_prioridade' => 0, 'origem' => ''];
    $prioridades = $prioridades ?? \iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento::rotulosPrioridade();
    $resumo = $resumo ?? ['total' => 0, 'critica' => 0, 'urgente' => 0, 'alta' => 0, 'media' => 0, 'baixa' => 0];
    $abrirUrl = static function (array $item): string {
        return url('/atendimento-estudante/registro?'.http_build_query([
            'fila_id' => $item['id'] ?? 0,
            'aluno_id' => $item['aluno_id'] ?? 0,
            'aluno' => $item['aluno'] ?? '',
            'motivo' => $item['motivo'] ?? '',
            'alerta_id' => $item['alerta_id'] ?? 0,
        ]));
    };
@endphp
<style>
    .fila-passos { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 0 0 14px; }
    .fila-passo {
        display: grid; grid-template-columns: 28px 1fr; gap: 8px; align-items: center;
        padding: 10px 12px; border-radius: 12px; background: color-mix(in srgb, var(--clara) 45%, #fff);
        border: 1px solid var(--linha);
    }
    .fila-passo .n {
        width: 28px; height: 28px; border-radius: 9px; display: grid; place-items: center;
        background: var(--cor); color: #fff; font-weight: 800; font-size: .78rem;
    }
    .fila-passo strong { display: block; font-size: .84rem; }
    .fila-passo small { display: block; color: var(--suave); font-size: .72rem; margin-top: 1px; }
    .fila-severidade { display: grid; grid-template-columns: repeat(5, 1fr); gap: 8px; }
    .fila-sev {
        position: relative; display: grid; gap: 2px; place-items: center; text-align: center;
        padding: 10px 6px; border-radius: 12px; border: 1px solid var(--linha); background: #fff;
        cursor: pointer; transition: border-color .15s ease, transform .15s ease, box-shadow .15s ease;
    }
    .fila-sev:hover { transform: translateY(-1px); }
    .fila-sev input { position: absolute; opacity: 0; pointer-events: none; }
    .fila-sev strong { font-size: .95rem; }
    .fila-sev small { color: var(--suave); font-size: .68rem; font-weight: 600; }
    .fila-sev[data-tom="baixa"] { --sev: #17663f; }
    .fila-sev[data-tom="media"] { --sev: #b86e00; }
    .fila-sev[data-tom="alta"] { --sev: #c0392b; }
    .fila-sev[data-tom="urgente"] { --sev: #9b2c2c; }
    .fila-sev[data-tom="critica"] { --sev: #7f1d1d; }
    .fila-sev:has(input:checked) {
        border-color: var(--sev); background: color-mix(in srgb, var(--sev) 10%, #fff);
        box-shadow: 0 0 0 2px color-mix(in srgb, var(--sev) 22%, transparent);
    }
    .fila-sev:has(input:checked) strong { color: var(--sev); }
    .fila-filtros {
        display: grid; grid-template-columns: 1.4fr repeat(3, minmax(120px, .7fr)) auto; gap: 8px; align-items: end;
    }
    .fila-filtros label { display: grid; gap: 4px; font-size: .75rem; font-weight: 700; color: var(--suave); }
    .fila-filtros input, .fila-filtros select {
        min-height: 36px; padding: 6px 8px; border: 1px solid var(--linha); border-radius: 8px; font: inherit; background: #fff;
    }
    .fila-chips { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 12px; }
    .fila-chip {
        display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 999px;
        border: 1px solid var(--linha); background: #fff; color: var(--tinta); text-decoration: none;
        font-size: .78rem; font-weight: 700;
    }
    .fila-chip.ativo { border-color: var(--cor); background: color-mix(in srgb, var(--clara) 70%, #fff); color: var(--cor); }
    .fila-chip .dot { width: 8px; height: 8px; border-radius: 50%; background: var(--tom, var(--cor)); }
    .fila-lista { list-style: none; margin: 0; padding: 0; display: grid; gap: 8px; }
    .fila-item {
        display: grid; grid-template-columns: 8px 48px 1fr auto; gap: 12px; align-items: center;
        padding: 12px 14px; border-radius: 12px; color: var(--tinta);
        background: var(--superficie, #fff); border: 1px solid var(--linha);
        transition: border-color .15s ease, background .15s ease;
    }
    .fila-item:hover { border-color: color-mix(in srgb, var(--sev, var(--cor)) 28%, var(--linha)); background: color-mix(in srgb, var(--clara, #eef2f7) 40%, #fff); }
    .fila-item .rail { align-self: stretch; border-radius: 999px; background: var(--sev, var(--cor)); }
    .fila-item .ord {
        width: 48px; height: 48px; border-radius: 12px; display: grid; place-items: center;
        background: color-mix(in srgb, var(--sev, var(--cor)) 12%, #fff); color: var(--sev, var(--cor));
        font-weight: 800; font-size: .95rem;
    }
    .fila-item strong { display: block; font-size: .95rem; }
    .fila-item small { display: block; color: var(--suave); margin-top: 2px; font-size: .78rem; font-weight: 500; }
    .fila-item .meta-badges { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 6px; }
    .fila-item .acoes-item { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; }
    .fila-item .acao {
        display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 8px;
        background: var(--cor); color: #fff; font-size: .78rem; font-weight: 700; white-space: nowrap;
        border: 0; cursor: pointer; font: inherit; text-decoration: none;
    }
    .fila-item .acao.agenda {
        background: var(--superficie, #fff); color: var(--cor); border: 1px solid var(--linha);
    }
    .fila-item .acao.agenda:hover { border-color: var(--cor); }
    .fila-item[data-tom="baixa"] { --sev: #17663f; }
    .fila-item[data-tom="media"] { --sev: #b86e00; }
    .fila-item[data-tom="alta"] { --sev: #c0392b; }
    .fila-item[data-tom="urgente"] { --sev: #9b2c2c; }
    .fila-item[data-tom="critica"] { --sev: #7f1d1d; }
    .fila-severos {
        margin: 0 0 12px; padding: 12px 14px; border-radius: 14px;
        background: linear-gradient(120deg, #fdeceb, #fff 60%); border: 1px solid color-mix(in srgb, #9b2c2c 25%, var(--linha));
    }
    .fila-severos h3 { margin: 0 0 8px; font-size: .9rem; color: #9b2c2c; display: flex; align-items: center; gap: 8px; }
    .fila-severos-lista { display: grid; gap: 6px; }
    .fila-severos-lista .acao {
        display: inline-flex; align-items: center; gap: 6px; padding: 8px 12px; border-radius: 8px;
        background: var(--cor); color: #fff; font-size: .78rem; font-weight: 700; border: 0; cursor: pointer; font: inherit;
    }
    .fila-severos-lista .acao.agenda {
        background: #fff; color: var(--cor); border: 1px solid var(--linha);
    }
    .fila-vazio {
        margin: 0; padding: 18px; border-radius: 14px; text-align: center;
        background: color-mix(in srgb, var(--clara) 45%, #fff); color: var(--suave); border: 1px dashed var(--linha);
    }
    @media (max-width: 960px) {
        .fila-passos, .fila-severidade, .fila-filtros { grid-template-columns: 1fr 1fr; }
        .fila-item { grid-template-columns: 8px 44px 1fr; }
        .fila-item .acoes-item { grid-column: 2 / -1; justify-self: start; }
    }
    @media (max-width: 640px) {
        .fila-passos, .fila-severidade, .fila-filtros { grid-template-columns: 1fr; }
    }
</style>

<div class="bloco">
    <h2 style="display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap">
        <span><i class="fa fa-list-ol"></i> Ordem de atendimento</span>
        <span style="font-size:.8rem;color:var(--suave);font-weight:600">
            {{ $resumoFiltrado['total'] ?? count($fila ?? []) }} na visão
            · {{ $resumo['total'] ?? 0 }} na fila
        </span>
    </h2>

    <div class="fila-chips">
        @php
            $base = url('/atendimento-estudante/fila');
            $chip = static function (array $extra = []) use ($filtros, $base): string {
                $q = array_filter(array_merge([
                    'q' => $filtros['q'] ?? '',
                    'prioridade' => $filtros['prioridade'] ?? 0,
                    'min_prioridade' => $filtros['min_prioridade'] ?? 0,
                    'origem' => $filtros['origem'] ?? '',
                ], $extra), static fn ($v) => $v !== '' && $v !== 0 && $v !== '0');
                return $base.($q ? ('?'.http_build_query($q)) : '');
            };
        @endphp
        <a class="fila-chip {{ empty($filtroAtivo) ? 'ativo' : '' }}" href="{{ $base }}">Todas · {{ $resumo['total'] ?? 0 }}</a>
        <a class="fila-chip {{ (int)($filtros['min_prioridade'] ?? 0) === 4 && (int)($filtros['prioridade'] ?? 0) === 0 ? 'ativo' : '' }}"
           href="{{ $chip(['min_prioridade' => 4, 'prioridade' => 0]) }}">
            <span class="dot" style="--tom:#9b2c2c"></span> Severos P4+ · {{ ($resumo['urgente'] ?? 0) + ($resumo['critica'] ?? 0) }}
        </a>
        <a class="fila-chip {{ (int)($filtros['prioridade'] ?? 0) === 5 ? 'ativo' : '' }}" href="{{ $chip(['prioridade' => 5, 'min_prioridade' => 0]) }}">
            <span class="dot" style="--tom:#7f1d1d"></span> Críticas · {{ $resumo['critica'] ?? 0 }}
        </a>
        <a class="fila-chip {{ ($filtros['origem'] ?? '') === 'busca_ativa' ? 'ativo' : '' }}" href="{{ $chip(['origem' => 'busca_ativa']) }}">
            Busca ativa
        </a>
    </div>

    @if(!empty($filtroAtivo) && !empty($severos))
        <div class="fila-severos">
            <h3><i class="fa fa-exclamation-triangle"></i> Mais severos na fila (sempre no topo, mesmo com filtros)</h3>
            <div class="fila-severos-lista">
                @foreach($severos as $s)
                    @php
                        $tom = \iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento::tomPrioridade((int) ($s['prioridade'] ?? 0));
                        $rotulo = \iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento::rotuloPrioridade((int) ($s['prioridade'] ?? 0));
                    @endphp
                    <div style="display:grid;grid-template-columns:auto 1fr auto;gap:10px;align-items:center;padding:8px 10px;border-radius:10px;background:#fff;border:1px solid color-mix(in srgb,#9b2c2c 18%,var(--linha))">
                        <span class="badge fail">P{{ $s['prioridade'] }} · {{ $rotulo }}</span>
                        <span>
                            <strong style="display:block">{{ $s['aluno'] }}</strong>
                            <small style="color:var(--suave)">{{ $s['motivo'] }}</small>
                        </span>
                        <span style="display:flex;gap:6px;flex-wrap:wrap">
                            @if(!empty($podeRegistrar) && (int)($s['id'] ?? 0) > 0)
                                <form method="post" action="{{ url('/atendimento-estudante/fila/'.$s['id'].'/atender') }}" style="margin:0">
                                    @csrf
                                    <button class="acao" type="submit" style="padding:6px 10px;font-size:.72rem"><i class="fa fa-handshake-o"></i> Atender</button>
                                </form>
                                <button type="button" class="acao agenda" style="padding:6px 10px;font-size:.72rem"
                                        data-buriti-modal="modal-agendar-fila"
                                        data-fila-id="{{ $s['id'] }}"
                                        data-fila-aluno="{{ $s['aluno'] }}"
                                        data-fila-motivo="{{ $s['motivo'] }}">
                                    <i class="fa fa-calendar"></i> Agendar
                                </button>
                            @else
                                <a href="{{ $abrirUrl($s) }}" style="font-weight:700;color:var(--cor);font-size:.78rem"><i class="fa fa-handshake-o"></i> Atender</a>
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if(!empty($fila))
        <ul class="fila-lista">
            @foreach($fila as $i => $item)
                @php
                    $p = (int) ($item['prioridade'] ?? 0);
                    $tom = \iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento::tomPrioridade($p);
                    $rotulo = \iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento::rotuloPrioridade($p);
                    $origem = ($item['origem'] ?? 'fila') === 'busca_ativa' ? 'Busca ativa' : 'Fila';
                @endphp
                <li>
                    <div class="fila-item" data-tom="{{ $tom }}">
                        <span class="rail" aria-hidden="true"></span>
                        <span class="ord">{{ $i + 1 }}º</span>
                        <span>
                            <strong>{{ $item['aluno'] }}</strong>
                            <small>{{ $item['motivo'] }} · {{ $item['criado_em'] ?? '' }}</small>
                            <span class="meta-badges">
                                <span class="badge {{ $p >= 4 ? 'fail' : ($p >= 3 ? 'warn' : 'ok') }}">P{{ $p }} · {{ $rotulo }}</span>
                                <span class="badge ok">{{ $origem }}</span>
                            </span>
                        </span>
                        <span class="acoes-item">
                            @if(!empty($podeRegistrar) && (int)($item['id'] ?? 0) > 0)
                                <form method="post" action="{{ url('/atendimento-estudante/fila/'.$item['id'].'/atender') }}" style="margin:0">
                                    @csrf
                                    <button class="acao" type="submit" title="Atender agora"><i class="fa fa-handshake-o"></i> Atender</button>
                                </form>
                                <button type="button" class="acao agenda"
                                        data-buriti-modal="modal-agendar-fila"
                                        data-fila-id="{{ $item['id'] }}"
                                        data-fila-aluno="{{ $item['aluno'] }}"
                                        data-fila-motivo="{{ $item['motivo'] }}"
                                        title="Agendar data e horário">
                                    <i class="fa fa-calendar"></i> Agendar
                                </button>
                            @else
                                <a class="acao" href="{{ $abrirUrl($item) }}"><i class="fa fa-handshake-o"></i> Atender</a>
                            @endif
                        </span>
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="fila-vazio">
            @if(!empty($filtroAtivo))
                Nenhum chamado com esses filtros.
                <a href="{{ url('/atendimento-estudante/fila') }}" style="color:var(--cor);font-weight:700">Limpar filtros</a>
            @else
                Fila vazia — use <strong>Adicionar à fila</strong>.
            @endif
        </p>
    @endif
</div>

@php
    $formAdd = view('atendimento::partials.fila-adicionar', [
        'alunos' => $alunos ?? [],
        'escopoEscola' => $escopoEscola ?? null,
        'prioridades' => $prioridades,
    ])->render();
    $formFiltro = view('atendimento::partials.fila-filtrar', [
        'filtros' => $filtros,
        'prioridades' => $prioridades,
        'filtroAtivo' => $filtroAtivo ?? false,
    ])->render();
@endphp
@include('buriti-ui::operacao-modal', [
    'id' => 'modal-adicionar-fila',
    'titulo' => 'Adicionar à fila',
    'lead' => 'Estudante → motivo → severidade. Mais severo entra primeiro.',
    'corpo' => $formAdd,
])
@include('buriti-ui::operacao-modal', [
    'id' => 'modal-filtrar-fila',
    'titulo' => 'Filtrar fila',
    'lead' => 'Ajuste a visão sem sair da ordem de atendimento.',
    'corpo' => $formFiltro,
])
@include('buriti-ui::operacao-modal', [
    'id' => 'modal-agendar-fila',
    'titulo' => 'Agendar a partir da fila',
    'lead' => 'Escolha data e horário. O item sai da fila e entra na agenda.',
    'corpo' => view('atendimento::partials.fila-agendar')->render(),
])
<script>
(function () {
    document.addEventListener('click', function (e) {
        var btn = e.target && e.target.closest && e.target.closest('[data-buriti-modal="modal-agendar-fila"][data-fila-id]');
        if (!btn) return;
        var id = btn.getAttribute('data-fila-id');
        var aluno = btn.getAttribute('data-fila-aluno') || '';
        var motivo = btn.getAttribute('data-fila-motivo') || '';
        var form = document.getElementById('form-agendar-fila');
        if (!form || !id) return;
        form.action = @json(url('/atendimento-estudante/fila')).replace(/\/?$/, '/') + id + '/agendar';
        var exibir = document.getElementById('agendar-aluno-exibir');
        var motivoInput = document.getElementById('agendar-motivo');
        if (exibir) exibir.value = aluno;
        if (motivoInput) motivoInput.value = motivo;
        var data = document.getElementById('agendar-data');
        if (data && !data.value) {
            var d = new Date();
            data.value = d.toISOString().slice(0, 10);
        }
    });
})();
</script>
@endsection
