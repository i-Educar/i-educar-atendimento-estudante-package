@extends('atendimento::layout')
@section('titulo', 'Equipe autorizada')
@section('migalha', 'Equipe')
@section('icone-tela', 'fa-users')
@section('titulo-tela', 'Equipe de atendimento')
@section('lead')
    Quem pode registrar atendimentos — orientadores, psicólogos, assistência social. Lista só quem tem permissão no módulo e no seu escopo.
@endsection
@section('acoes-topo')
    <a class="botao claro icone" href="{{ url('/atendimento-estudante/registro') }}" title="Registros" aria-label="Registros"><i aria-hidden="true" class="fa fa-file-text-o"></i></a>
@endsection

@section('conteudo')
    <div class="fluxo-sep">Autorizar profissional</div>
    <section class="fluxo-bloco equipe">
        <header class="fluxo-cabeca">
            <div>
                <h2><i class="fa fa-plus"></i> Incluir na equipe</h2>
                <p>Só membros ativos (ou gestores SME) conseguem abrir e gravar registros.</p>
            </div>
            <span class="selo-fluxo">Incluir</span>
        </header>
        <form class="form-grid" method="post" action="{{ url('/atendimento-estudante/equipe') }}">
            @csrf
            @include('buriti-ui::select-usuario', [
                'campo' => 'user_id',
                'rotulo' => 'Pessoa do i-Educar',
                'usuarios' => $usuarios ?? [],
                'obrigatorio' => true,
                'ajuda' => empty($usuarios)
                    ? 'Ninguém elegível agora (já na equipe, sem permissão do módulo ou fora do escopo da escola).'
                    : 'Aparecem pessoas com menu de atendimento no seu escopo, ainda não autorizadas.',
            ])
            <label>Papel na equipe
                <select name="papel" required>
                    @foreach(($papeis ?? []) as $k => $rotulo)
                        <option value="{{ $k }}">{{ $rotulo }}</option>
                    @endforeach
                </select>
            </label>
            <div class="acoes"><button class="botao" type="submit"><i class="fa fa-user-plus"></i> Autorizar</button></div>
        </form>
    </section>

    <div class="fluxo-sep">Equipe atual</div>
    <section class="fluxo-bloco consulta">
        <header class="fluxo-cabeca">
            <div>
                <h2><i class="fa fa-users"></i> Membros autorizados</h2>
                <p>Quem já pode registrar atendimentos nesta unidade.</p>
            </div>
            <span class="selo-fluxo">Lista</span>
        </header>
        @php $ativos = array_values(array_filter($membros ?? [], fn ($m) => !empty($m['ativo']))); @endphp
        @if($ativos === [])
            <p style="color:var(--suave);margin:0">Nenhum membro ativo. Enquanto a equipe estiver vazia, gestores podem registrar (bootstrap).</p>
        @else
            <table>
                <thead><tr><th>Nome</th><th>Login</th><th>Papel</th><th></th></tr></thead>
                <tbody>
                    @foreach($ativos as $m)
                        <tr>
                            <td>{{ $m['nome'] }}</td>
                            <td>{{ $m['login'] ?? '—' }}</td>
                            <td><span class="badge ok">{{ $m['papel_rotulo'] }}</span></td>
                            <td>
                                <form method="post" action="{{ url('/atendimento-estudante/equipe/'.$m['id'].'/remover') }}" onsubmit="return confirm('Desativar este membro?')">
                                    @csrf
                                    <button class="botao claro" type="submit"><i class="fa fa-user-times"></i> Desativar</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
