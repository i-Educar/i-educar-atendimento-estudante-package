<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Http\Controllers;

use App\User;
use iEducar\Packages\BuritiAtendimentoEstudante\Services\Agendamento;
use iEducar\Packages\BuritiAtendimentoEstudante\Services\EquipeAtendimento;
use iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento;
use iEducar\Packages\BuritiAtendimentoEstudante\Services\PocRegistro;
use iEducar\Packages\BuritiAtendimentoEstudante\Services\RegistroAtendimento;
use iEducar\Packages\BuritiAtendimentoEstudante\Support\EscopoEscola;
use iEducar\Packages\BuritiLagunaAmbiente\Support\AnexoFluxo;
use iEducar\Packages\BuritiLagunaAmbiente\Support\AuditoriaFluxo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class AtendimentoController extends Controller
{
    public function index(): View
    {
        $fila = FilaAtendimento::ordenar($this->carregarFila());
        $equipe = array_values(array_filter(EquipeAtendimento::listar(), static fn (array $m): bool => $m['ativo']));
        $agendas = $this->filtrarPorEscola(PocRegistro::listar('agenda'));
        $registros = $this->filtrarPorEscola(PocRegistro::listar('registro'));
        $finalizados = count(array_filter($registros, static fn ($r) => ! empty($r['payload']['finalizado_em'] ?? $r['payload']['finalizado'] ?? null)));
        $hoje = date('Y-m-d');
        $agendaHoje = count(array_filter($agendas, static fn ($a) => str_starts_with((string) ($a['payload']['data'] ?? $a['payload']['quando'] ?? ''), $hoje)));

        $chamados = [];
        foreach (array_slice($fila, 0, 8) as $i => $item) {
            $urgente = ((int) ($item['prioridade'] ?? 0)) >= 3;
            $chamados[] = [
                'ordem' => ($i + 1).'º',
                'titulo' => (string) ($item['aluno'] ?? 'Aluno'),
                'meta' => trim(($item['motivo'] ?? '—').' · P'.($item['prioridade'] ?? '—').' · '.($item['criado_em'] ?? '')),
                'classe' => $urgente ? 'urgente' : '',
                'acao_rotulo' => 'Atender',
                'acao_icone' => 'fa-handshake-o',
                'url' => $this->urlAbrirFila($item),
            ];
        }
        foreach (array_slice($agendas, 0, 4) as $a) {
            $p = $a['payload'] ?? [];
            $quando = (string) ($p['data'] ?? $p['quando'] ?? $a['meta'] ?? '—');
            $horario = (string) ($p['horario'] ?? '');
            $chamados[] = [
                'ordem' => 'Ag',
                'titulo' => (string) ($p['aluno'] ?? $a['titulo'] ?? 'Agenda'),
                'meta' => trim('Agenda · '.$quando.($horario !== '' ? ' '.$horario : '').' · '.($p['motivo'] ?? '')),
                'classe' => 'agenda',
                'acao_rotulo' => 'Abrir',
                'acao_icone' => 'fa-calendar-check-o',
                'url' => $this->urlAbrirAgenda((int) ($a['id'] ?? 0), $p),
            ];
        }

        $proximo = $fila[0] ?? null;

        return view('atendimento::painel', [
            'kpis' => [
                ['rotulo' => 'Na fila', 'valor' => count($fila), 'icone' => 'fa-users', 'tom' => count($fila) ? 'var(--ambar)' : 'var(--ok)', 'url' => '/atendimento-estudante/fila'],
                ['rotulo' => 'Agendados', 'valor' => count($agendas), 'icone' => 'fa-calendar', 'tom' => 'var(--destaque)', 'url' => '/atendimento-estudante/agenda'],
                ['rotulo' => 'Agenda hoje', 'valor' => $agendaHoje, 'icone' => 'fa-sun-o', 'tom' => '#0e7490', 'url' => '/atendimento-estudante/agenda'],
                ['rotulo' => 'Atendidos', 'valor' => count($registros), 'icone' => 'fa-file-text-o', 'tom' => 'var(--cor)', 'url' => '/atendimento-estudante/historico'],
                ['rotulo' => 'Finalizados', 'valor' => $finalizados, 'icone' => 'fa-check', 'tom' => 'var(--ok)', 'url' => '/atendimento-estudante/historico'],
                ['rotulo' => 'Equipe', 'valor' => count($equipe), 'icone' => 'fa-id-badge', 'tom' => 'var(--cor)', 'url' => '/atendimento-estudante/equipe'],
            ],
            'destaques' => [
                [
                    'titulo' => $proximo ? 'Próximo da fila' : 'Fila vazia',
                    'meta' => $proximo['aluno'] ?? 'Nenhum aluno aguardando',
                    'icone' => 'fa-handshake-o',
                    'tom' => 'var(--cor)',
                    'corpo' => $proximo
                        ? (($proximo['motivo'] ?? '').' · prioridade '.$proximo['prioridade'])
                        : ('Inclua demanda na fila'.($this->rotuloEscopo() ? ' ('.$this->rotuloEscopo().')' : '').'.'),
                    'url' => $proximo ? $this->urlAbrirFila($proximo) : '/atendimento-estudante/fila',
                    'acao_rotulo' => $proximo ? 'Abrir chamado e atender' : 'Abrir fila',
                ],
                [
                    'titulo' => EquipeAtendimento::podeRegistrar() ? 'Você pode registrar' : 'Sem permissão de registro',
                    'meta' => EquipeAtendimento::membroAtual()['papel_rotulo'] ?? 'Admin / institucional / equipe',
                    'icone' => 'fa-user',
                    'tom' => EquipeAtendimento::podeRegistrar() ? 'var(--ok)' : 'var(--ambar)',
                    'corpo' => count($equipe)
                        ? count($equipe).' profissional(is) autorizado(s) na equipe.'
                        : 'Equipe vazia — qualquer gestor pode registrar até o primeiro cadastro.',
                    'url' => '/atendimento-estudante/equipe',
                    'acao_rotulo' => 'Ver equipe',
                ],
            ],
            'chamados' => $chamados,
            'resumo' => 'Atendimento ao estudante'.($this->rotuloEscopo() ? ' · '.$this->rotuloEscopo() : '').' · clique em um item da fila/agenda para abrir o chamado.',
            'atalhos' => [
                ['url' => '/atendimento-estudante/agenda', 'icone' => 'fa-calendar', 'rotulo' => 'Agenda', 'meta' => 'Marcar horário'],
                ['url' => '/atendimento-estudante/fila', 'icone' => 'fa-users', 'rotulo' => 'Fila', 'meta' => 'Demanda espontânea'],
                ['url' => '/atendimento-estudante/registro', 'icone' => 'fa-handshake-o', 'rotulo' => 'Atender', 'meta' => 'Registrar e finalizar'],
                ['url' => '/atendimento-estudante/historico', 'icone' => 'fa-history', 'rotulo' => 'Histórico', 'meta' => 'Por aluno/atendente'],
                ['url' => '/atendimento-estudante/equipe', 'icone' => 'fa-id-badge', 'rotulo' => 'Equipe', 'meta' => 'Quem registra'],
            ],
            'escopoEscola' => $this->rotuloEscopo(),
            'podeRegistrar' => EquipeAtendimento::podeRegistrar(),
        ]);
    }

    /**
     * @param  array{id?:int,aluno?:string,aluno_id?:int,motivo?:string}  $item
     */
    private function urlAbrirFila(array $item): string
    {
        $id = (int) ($item['id'] ?? 0);
        if ($id <= 0) {
            return '/atendimento-estudante/fila';
        }

        return '/atendimento-estudante/registro?'.http_build_query([
            'fila_id' => $id,
            'aluno_id' => (int) ($item['aluno_id'] ?? 0),
            'aluno' => (string) ($item['aluno'] ?? ''),
            'motivo' => (string) ($item['motivo'] ?? ''),
            'alerta_id' => (int) ($item['alerta_id'] ?? 0),
        ]);
    }

    /**
     * @param  array<string,mixed>  $payload
     */
    private function urlAbrirAgenda(int $id, array $payload): string
    {
        if ($id <= 0) {
            return '/atendimento-estudante/agenda';
        }

        return '/atendimento-estudante/registro?'.http_build_query([
            'agenda_id' => $id,
            'aluno_id' => (int) ($payload['aluno_id'] ?? 0),
            'aluno' => (string) ($payload['aluno'] ?? ''),
            'motivo' => (string) ($payload['motivo'] ?? ''),
        ]);
    }

    public function fila(Request $request): View
    {
        $completa = FilaAtendimento::ordenar($this->carregarFila());
        $filtros = [
            'q' => trim((string) $request->query('q', '')),
            'prioridade' => (int) $request->query('prioridade', 0),
            'min_prioridade' => (int) $request->query('min_prioridade', 0),
            'origem' => trim((string) $request->query('origem', '')),
        ];
        $filtrada = FilaAtendimento::filtrar($completa, $filtros);
        $filtroAtivo = $filtros['q'] !== ''
            || $filtros['prioridade'] > 0
            || $filtros['min_prioridade'] > 0
            || $filtros['origem'] !== '';

        return view('atendimento::fila', [
            'fila' => $filtrada,
            'filaCompleta' => $completa,
            'severos' => FilaAtendimento::maisSeveros($completa),
            'resumo' => FilaAtendimento::resumoSeveridade($completa),
            'resumoFiltrado' => FilaAtendimento::resumoSeveridade($filtrada),
            'filtros' => $filtros,
            'filtroAtivo' => $filtroAtivo,
            'prioridades' => FilaAtendimento::rotulosPrioridade(),
            'alunos' => $this->alunosReais(),
            'escopoEscola' => $this->rotuloEscopo(),
            'podeRegistrar' => EquipeAtendimento::podeRegistrar(),
        ]);
    }

    public function salvarFila(Request $request): RedirectResponse
    {
        if (! PocRegistro::disponivel()) {
            return back()->with('erro', 'Schema atendimento.poc_registro ausente.');
        }

        $alunoId = (int) $request->input('aluno_id', 0);
        $aluno = trim((string) $request->input('aluno', ''));
        $motivo = trim((string) $request->input('motivo', ''));
        $prioridade = FilaAtendimento::normalizarPrioridade((int) $request->input('prioridade', 2));

        if (EscopoEscola::restringeEscola() && $alunoId <= 0) {
            return back()->with('erro', 'Selecione um aluno da sua escola.');
        }
        if ($aluno === '' && $alunoId === 0) {
            return back()->with('erro', 'Selecione um aluno ou informe o nome.');
        }
        if ($motivo === '') {
            return back()->with('erro', 'Informe o motivo do atendimento.');
        }

        $alunoNome = $aluno !== '' ? $aluno : ('Aluno #'.$alunoId);
        $escolaId = $this->escolaDoAluno($alunoId) ?? $this->primeiraEscolaUsuario();

        if (EscopoEscola::restringeEscola() && ($escolaId === null || ! in_array($escolaId, EscopoEscola::escolasDoUsuario() ?? [], true))) {
            return back()->with('erro', 'Aluno fora das escolas vinculadas ao seu usuário.');
        }

        PocRegistro::gravar('fila', $alunoNome, 'Prioridade '.$prioridade, [
            'aluno_id' => $alunoId,
            'aluno' => $alunoNome,
            'motivo' => $motivo,
            'prioridade' => $prioridade,
            'escola_id' => $escolaId,
            'criado_em' => now()->format('Y-m-d H:i'),
        ]);

        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\Notificador::class)) {
            \iEducar\Packages\BuritiLagunaAmbiente\Support\Notificador::paraProcesso(
                \iEducar\Packages\BuritiAtendimentoEstudante\Support\Processos::FILA,
                "Novo na fila de atendimento: {$alunoNome} — {$motivo} (P{$prioridade}).",
                '/atendimento-estudante/fila',
                $escolaId,
            );
        }

        return redirect('/atendimento-estudante/fila')
            ->with('ok', "Aluno '{$alunoNome}' inserido na fila (P{$prioridade}).");
    }

    public function agenda(): View
    {
        $itens = [];
        foreach ($this->filtrarPorEscola(PocRegistro::listar('agenda')) as $r) {
            $p = $r['payload'];
            $status = (string) ($p['status'] ?? Agendamento::STATUS_AGENDADO);
            $registroId = (int) ($p['registro_id'] ?? 0);
            $itens[] = [
                'id' => $r['id'],
                'titulo' => ($p['data'] ?? '').' '.($p['horario'] ?? '—').' · '.($p['aluno'] ?? $r['titulo']),
                'meta' => ($p['sala'] ?? 'Sala a definir').' · '.($p['motivo'] ?? '—'),
                'badge' => Agendamento::rotuloStatus($status),
                'badge_tom' => Agendamento::tomStatus($status),
                'corpo' => $r['meta'] ?? '',
                'pode_atender' => in_array($status, [Agendamento::STATUS_AGENDADO, Agendamento::STATUS_EM_ATENDIMENTO], true)
                    && $registroId <= 0,
                'registro_id' => $registroId,
                'abrir_url' => $registroId > 0
                    ? '/atendimento-estudante/registro/'.$registroId
                    : $this->urlAbrirAgenda((int) $r['id'], $p),
            ];
        }

        return view('atendimento::agenda', [
            'itens' => $itens,
            'alunos' => $this->alunosReais(),
            'escopoEscola' => $this->rotuloEscopo(),
            'podeRegistrar' => EquipeAtendimento::podeRegistrar(),
            'hoje' => date('Y-m-d'),
        ]);
    }

    public function salvarAgenda(Request $request): RedirectResponse
    {
        if (! PocRegistro::disponivel()) {
            return back()->with('erro', 'Schema atendimento.poc_registro ausente.');
        }

        $alunoId = (int) $request->input('aluno_id', 0);
        $aluno = trim((string) $request->input('aluno', ''));
        $data = trim((string) $request->input('data', date('Y-m-d')));
        $horario = trim((string) $request->input('horario', ''));
        $sala = trim((string) $request->input('sala', ''));
        $motivo = trim((string) $request->input('motivo', ''));
        $confirmado = $request->boolean('confirmado');

        if (EscopoEscola::restringeEscola() && $alunoId <= 0) {
            return back()->with('erro', 'Selecione um aluno da sua escola.');
        }
        if ($aluno === '' || $horario === '') {
            return back()->with('erro', 'Aluno e horário são obrigatórios.');
        }
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $horario, $hm)) {
            $horario = sprintf('%02d:%02d', (int) $hm[1], (int) $hm[2]);
        }

        $escolaId = $this->escolaDoAluno($alunoId) ?? $this->primeiraEscolaUsuario();
        if (EscopoEscola::restringeEscola() && ($escolaId === null || ! in_array($escolaId, EscopoEscola::escolasDoUsuario() ?? [], true))) {
            return back()->with('erro', 'Aluno fora das escolas vinculadas ao seu usuário.');
        }

        PocRegistro::gravar('agenda', $aluno, $data.' '.$horario.($sala !== '' ? ' · '.$sala : ''), [
            'aluno_id' => $alunoId,
            'aluno' => $aluno,
            'data' => $data,
            'horario' => $horario,
            'sala' => $sala,
            'motivo' => $motivo,
            'confirmado' => $confirmado,
            'status' => Agendamento::STATUS_AGENDADO,
            'escola_id' => $escolaId,
            'criado_em' => now()->toDateTimeString(),
        ]);

        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\Notificador::class)) {
            \iEducar\Packages\BuritiLagunaAmbiente\Support\Notificador::paraProcesso(
                \iEducar\Packages\BuritiAtendimentoEstudante\Support\Processos::AGENDA,
                "Novo agendamento: {$aluno} em {$data} às {$horario}".($motivo !== '' ? " — {$motivo}" : '').'.',
                '/atendimento-estudante/agenda',
                $escolaId,
            );
        }

        return redirect('/atendimento-estudante/agenda')->with('ok', "Agenda criada: {$aluno} em {$data} às {$horario}.");
    }

    public function atenderAgenda(int $id): RedirectResponse
    {
        if (! EquipeAtendimento::podeRegistrar()) {
            return back()->with('erro', 'Sem permissão para registrar — cadastre-se na equipe autorizada.');
        }
        $agenda = PocRegistro::buscar($id);
        if ($agenda === null || $agenda['tipo'] !== 'agenda') {
            return back()->with('erro', 'Agenda não encontrada.');
        }
        $p = $agenda['payload'];
        if (! empty($p['registro_id'])) {
            return redirect('/atendimento-estudante/registro/'.(int) $p['registro_id']);
        }

        $p['status'] = Agendamento::STATUS_EM_ATENDIMENTO;
        PocRegistro::atualizar($id, $p, null, 'Em atendimento');

        return redirect('/atendimento-estudante/registro?'.http_build_query([
            'agenda_id' => $id,
            'aluno_id' => (int) ($p['aluno_id'] ?? 0),
            'aluno' => (string) ($p['aluno'] ?? ''),
            'motivo' => (string) ($p['motivo'] ?? ''),
        ]));
    }

    public function registro(Request $request): View
    {
        $prefill = [
            'aluno_id' => (int) $request->query('aluno_id', 0),
            'aluno' => (string) $request->query('aluno', ''),
            'motivo' => (string) $request->query('motivo', ''),
            'fila_id' => (int) $request->query('fila_id', 0),
            'agenda_id' => (int) $request->query('agenda_id', 0),
            'alerta_id' => (int) $request->query('alerta_id', 0),
        ];

        $espelho = null;
        if ($prefill['aluno_id'] > 0 && class_exists(\iEducar\Packages\BuritiBuscaAtiva\Services\EspelhoChamadaService::class)) {
            $espelho = \iEducar\Packages\BuritiBuscaAtiva\Services\EspelhoChamadaService::paraMatricula(
                $this->matriculaDoAluno($prefill['aluno_id']) ?? 0,
                $prefill['alerta_id'] > 0 ? $prefill['alerta_id'] : null,
                $prefill['aluno_id'],
            );
        }

        return view('atendimento::registro', [
            'alunos' => $this->alunosReais(),
            'equipe' => array_values(array_filter(EquipeAtendimento::listar(), static fn (array $m): bool => $m['ativo'])),
            'escopoEscola' => $this->rotuloEscopo(),
            'podeRegistrar' => EquipeAtendimento::podeRegistrar(),
            'membro' => EquipeAtendimento::membroAtual(),
            'prefill' => $prefill,
            'tipos' => $this->tiposAtendimento(),
            'parentescos' => RegistroAtendimento::grausParentesco(),
            'espelho' => $espelho,
        ]);
    }

    public function salvarRegistro(Request $request): RedirectResponse
    {
        if (! EquipeAtendimento::podeRegistrar()) {
            return back()->with('erro', 'Seu usuário não está na equipe autorizada a registrar atendimentos.');
        }
        if (! PocRegistro::disponivel()) {
            return back()->with('erro', 'Schema atendimento.poc_registro ausente.');
        }

        $alunoId = (int) $request->input('aluno_id', 0);
        $aluno = trim((string) $request->input('aluno', ''));
        $motivo = trim((string) $request->input('motivo', ''));
        $tipo = trim((string) $request->input('tipo', 'outro'));
        $detalhes = trim((string) $request->input('detalhes', $request->input('desfecho', '')));
        $encaminhamento = trim((string) $request->input('encaminhamento', ''));
        $filaId = (int) $request->input('fila_id', 0);
        $agendaId = (int) $request->input('agenda_id', 0);

        // Registrar a partir da agenda ou da fila finaliza o atendimento.
        $status = RegistroAtendimento::STATUS_FINALIZADO;
        if ($request->input('status') === RegistroAtendimento::STATUS_ANDAMENTO && $agendaId <= 0 && $filaId <= 0) {
            $status = RegistroAtendimento::STATUS_ANDAMENTO;
        }
        if ($encaminhamento !== '') {
            $status = RegistroAtendimento::STATUS_ENCAMINHADO;
        }

        if (EscopoEscola::restringeEscola() && $alunoId <= 0) {
            return back()->with('erro', 'Selecione um aluno da sua escola.');
        }
        if ($aluno === '' || $detalhes === '') {
            return back()->with('erro', 'Aluno e detalhes do que foi feito são obrigatórios.');
        }

        $escolaId = $this->escolaDoAluno($alunoId) ?? $this->primeiraEscolaUsuario();
        if (EscopoEscola::restringeEscola() && ($escolaId === null || ! in_array($escolaId, EscopoEscola::escolasDoUsuario() ?? [], true))) {
            return back()->with('erro', 'Aluno fora das escolas vinculadas ao seu usuário.');
        }

        $membro = EquipeAtendimento::membroAtual();
        $user = Auth::user();
        $participantes = $this->participantesDoRequest($request);

        $anexos = [];
        if ($request->hasFile('anexo')) {
            try {
                $anexo = AnexoFluxo::salvar(
                    $request->file('anexo'),
                    'atendimento/registros',
                    ['pdf', 'jpg', 'jpeg', 'png'],
                    (int) config('atendimento.anexo_max_kb', 5120)
                );
                $anexos[] = $anexo;
            } catch (Throwable $e) {
                return back()->with('erro', 'Anexo: '.$e->getMessage());
            }
        }

        $acompanhanteNome = trim((string) $request->input('acompanhante_nome', ''));
        $acompanhanteDoc = trim((string) $request->input('acompanhante_documento', ''));
        $acompanhanteParentesco = trim((string) $request->input('acompanhante_parentesco', ''));
        if ($acompanhanteNome !== '' && $acompanhanteParentesco === '') {
            return back()->with('erro', 'Informe o grau de parentesco do acompanhante com a criança.');
        }

        $matriculaId = $this->matriculaDoAluno($alunoId);
        $alertaId = (int) $request->input('alerta_id', 0);
        if ($alertaId <= 0 && $filaId > 0) {
            $fila = PocRegistro::buscar($filaId);
            $alertaId = (int) ($fila['payload']['alerta_id'] ?? 0);
        }

        $id = RegistroAtendimento::abrir([
            'aluno_id' => $alunoId,
            'aluno' => $aluno,
            'motivo' => $motivo !== '' ? $motivo : $tipo,
            'tipo' => $tipo,
            'detalhes' => $detalhes,
            'desfecho' => $detalhes,
            'status' => $status,
            'encaminhamento' => $encaminhamento !== '' ? $encaminhamento : null,
            'escola_id' => $escolaId,
            'atendente_id' => $user?->getKey(),
            'atendente' => $membro['nome'] ?? ($user->name ?? $user->login ?? 'Usuário'),
            'papel' => $membro['papel_rotulo'] ?? null,
            'participantes' => $participantes,
            'fila_id' => $filaId,
            'agenda_id' => $agendaId,
            'anexos' => $anexos,
            'devolutiva_escola' => null,
            'acompanhante' => [
                'nome' => $acompanhanteNome,
                'documento' => $acompanhanteDoc,
                'parentesco' => $acompanhanteParentesco,
            ],
            'matricula_id' => $matriculaId,
            'alerta_id' => $alertaId > 0 ? $alertaId : null,
        ]);

        AuditoriaFluxo::registrar(
            static fn (string $t, string $tit, ?string $m, array $pay): int => PocRegistro::gravar($t, $tit, $m, $pay),
            'registro',
            "Atendimento #{$id} · {$aluno} · {$status}",
            $id
        );

        return redirect('/atendimento-estudante/registro/'.$id)
            ->with('ok', $status === RegistroAtendimento::STATUS_FINALIZADO
                ? "Atendimento #{$id} registrado e finalizado."
                : "Atendimento #{$id} gravado.");
    }

    public function detalheRegistro(int $id): View|RedirectResponse
    {
        $reg = PocRegistro::buscar($id);
        if ($reg === null || $reg['tipo'] !== 'registro') {
            return redirect('/atendimento-estudante/historico')->with('erro', 'Registro não encontrado.');
        }
        if (! $this->registroNoEscopo($reg)) {
            return redirect('/atendimento-estudante/historico')->with('erro', 'Registro fora do seu escopo.');
        }

        $payload = $reg['payload'] ?? [];
        $espelho = null;
        if (class_exists(\iEducar\Packages\BuritiBuscaAtiva\Services\EspelhoChamadaService::class)) {
            $espelho = \iEducar\Packages\BuritiBuscaAtiva\Services\EspelhoChamadaService::paraMatricula(
                (int) ($payload['matricula_id'] ?? 0),
                ! empty($payload['alerta_id']) ? (int) $payload['alerta_id'] : null,
                (int) ($payload['aluno_id'] ?? 0),
            );
        }

        return view('atendimento::registro-detalhe', [
            'registro' => $reg,
            'podeRegistrar' => EquipeAtendimento::podeRegistrar(),
            'espelho' => $espelho,
            'parentescos' => RegistroAtendimento::grausParentesco(),
        ]);
    }

    public function finalizarRegistro(int $id): RedirectResponse
    {
        if (! EquipeAtendimento::podeRegistrar()) {
            return back()->with('erro', 'Sem permissão para finalizar.');
        }
        $reg = PocRegistro::buscar($id);
        if ($reg === null || $reg['tipo'] !== 'registro' || ! $this->registroNoEscopo($reg)) {
            return back()->with('erro', 'Registro não encontrado.');
        }
        RegistroAtendimento::finalizar($id, trim((string) request()->input('complemento', '')));
        AuditoriaFluxo::registrar(
            static fn (string $t, string $tit, ?string $m, array $pay): int => PocRegistro::gravar($t, $tit, $m, $pay),
            'finalizar',
            "Atendimento #{$id} finalizado",
            $id
        );

        return redirect('/atendimento-estudante/registro/'.$id)->with('ok', "Atendimento #{$id} marcado como finalizado.");
    }

    public function anexarRegistro(Request $request, int $id): RedirectResponse
    {
        if (! EquipeAtendimento::podeRegistrar()) {
            return back()->with('erro', 'Sem permissão.');
        }
        $reg = PocRegistro::buscar($id);
        if ($reg === null || $reg['tipo'] !== 'registro' || ! $this->registroNoEscopo($reg)) {
            return back()->with('erro', 'Registro não encontrado.');
        }
        if (! $request->hasFile('anexo')) {
            return back()->with('erro', 'Selecione um arquivo PDF ou imagem.');
        }
        try {
            $anexo = AnexoFluxo::salvar(
                $request->file('anexo'),
                'atendimento/registros/'.$id,
                ['pdf', 'jpg', 'jpeg', 'png'],
                (int) config('atendimento.anexo_max_kb', 5120)
            );
        } catch (Throwable $e) {
            return back()->with('erro', 'Anexo: '.$e->getMessage());
        }
        $p = $reg['payload'];
        $p['anexos'] = array_values(array_merge($p['anexos'] ?? [], [$anexo]));
        PocRegistro::atualizar($id, $p);
        AuditoriaFluxo::registrar(
            static fn (string $t, string $tit, ?string $m, array $pay): int => PocRegistro::gravar($t, $tit, $m, $pay),
            'anexo',
            'Anexo '.$anexo['nome'].' no atendimento #'.$id,
            $id
        );

        return redirect('/atendimento-estudante/registro/'.$id)->with('ok', 'Anexo gravado.');
    }

    public function baixarAnexo(int $id, int $idx): BinaryFileResponse|RedirectResponse
    {
        $reg = PocRegistro::buscar($id);
        if ($reg === null || $reg['tipo'] !== 'registro' || ! $this->registroNoEscopo($reg)) {
            return redirect('/atendimento-estudante/historico')->with('erro', 'Registro não encontrado.');
        }
        $anexo = $reg['payload']['anexos'][$idx] ?? null;
        if (! is_array($anexo) || empty($anexo['path'])) {
            return redirect('/atendimento-estudante/registro/'.$id)->with('erro', 'Anexo não encontrado.');
        }
        $abs = AnexoFluxo::caminhoAbsoluto((string) $anexo['path']);
        if ($abs === null) {
            return redirect('/atendimento-estudante/registro/'.$id)->with('erro', 'Arquivo ausente no disco.');
        }

        return response()->download($abs, (string) ($anexo['nome'] ?? 'anexo.pdf'));
    }

    public function salvarDevolutiva(Request $request, int $id): RedirectResponse
    {
        if (! EquipeAtendimento::podeRegistrar()) {
            return back()->with('erro', 'Sem permissão.');
        }
        $reg = PocRegistro::buscar($id);
        if ($reg === null || $reg['tipo'] !== 'registro' || ! $this->registroNoEscopo($reg)) {
            return back()->with('erro', 'Registro não encontrado.');
        }
        $texto = trim((string) $request->input('devolutiva_escola', ''));
        if ($texto === '') {
            return back()->with('erro', 'Informe a devolutiva à escola.');
        }
        $p = $reg['payload'];
        $p['devolutiva_escola'] = $texto;
        $p['devolutiva_em'] = now()->toDateTimeString();
        $p['devolutiva_por'] = AuditoriaFluxo::usuario();
        PocRegistro::atualizar($id, $p);
        AuditoriaFluxo::registrar(
            static fn (string $t, string $tit, ?string $m, array $pay): int => PocRegistro::gravar($t, $tit, $m, $pay),
            'devolutiva',
            'Devolutiva à escola no atendimento #'.$id,
            $id
        );

        return redirect('/atendimento-estudante/registro/'.$id)->with('ok', 'Devolutiva registrada.');
    }

    public function config(): RedirectResponse
    {
        return redirect('/configuracoes/modulos?modulo=atendimento')
            ->with('ok', 'Parâmetros do atendimento ficam em Configurações → Módulos.');
    }

    public function historico(Request $request): View
    {
        $aluno = trim((string) $request->query('aluno', ''));
        $atendente = trim((string) $request->query('atendente', ''));
        $alunoId = (int) $request->query('aluno_id', 0);
        $atendenteId = (int) $request->query('atendente_id', 0);

        $regs = RegistroAtendimento::filtrarHistorico(
            $this->filtrarPorEscola(PocRegistro::listar('registro')),
            $aluno !== '' ? $aluno : null,
            $atendente !== '' ? $atendente : null,
            $atendenteId > 0 ? $atendenteId : null,
            $alunoId > 0 ? $alunoId : null,
        );

        $linhas = [];
        foreach ($regs as $r) {
            $p = $r['payload'];
            $status = (string) ($p['status'] ?? 'finalizado');
            $parts = array_map(static fn ($x) => (string) ($x['nome'] ?? ''), $p['participantes'] ?? []);
            $linhas[] = [
                'id' => $r['id'],
                'titulo' => '#'.$r['id'].' · '.($p['aluno'] ?? $r['titulo']),
                'meta' => ($r['created_at'] ?? '').' · '.($p['tipo'] ?? '—')
                    .(! empty($p['atendente']) ? ' · '.$p['atendente'] : ''),
                'badge' => match ($status) {
                    'em_andamento' => 'Em andamento',
                    'encaminhado' => 'Encaminhado',
                    'encerrado', 'finalizado' => 'Finalizado',
                    default => $status,
                },
                'badge_tom' => $status === 'em_andamento' ? 'warn' : 'ok',
                'corpo' => (string) ($p['detalhes'] ?? $p['desfecho'] ?? ''),
                'participantes' => implode(', ', array_filter($parts)),
            ];
        }

        return view('atendimento::historico', [
            'linhas' => $linhas,
            'filtros' => [
                'aluno' => $aluno,
                'atendente' => $atendente,
                'aluno_id' => $alunoId,
                'atendente_id' => $atendenteId,
            ],
            'alunos' => $this->alunosReais(),
            'equipe' => EquipeAtendimento::listar(),
            'escopoEscola' => $this->rotuloEscopo(),
        ]);
    }

    public function exportarHistorico(Request $request): Response|RedirectResponse
    {
        $aluno = trim((string) $request->input('aluno', $request->query('aluno', '')));
        $atendente = trim((string) $request->input('atendente', $request->query('atendente', '')));
        $alunoId = (int) $request->input('aluno_id', $request->query('aluno_id', 0));
        $atendenteId = (int) $request->input('atendente_id', $request->query('atendente_id', 0));

        $regs = RegistroAtendimento::filtrarHistorico(
            $this->filtrarPorEscola(PocRegistro::listar('registro')),
            $aluno !== '' ? $aluno : null,
            $atendente !== '' ? $atendente : null,
            $atendenteId > 0 ? $atendenteId : null,
            $alunoId > 0 ? $alunoId : null,
        );

        $linhas = [];
        foreach ($regs as $r) {
            $p = $r['payload'];
            $parts = array_map(static fn ($x) => (string) ($x['nome'] ?? ''), $p['participantes'] ?? []);
            $linhas[] = [
                $r['id'],
                (string) ($p['aluno'] ?? $r['titulo'] ?? ''),
                (string) ($r['created_at'] ?? ''),
                (string) ($p['tipo'] ?? ''),
                (string) ($p['atendente'] ?? ''),
                (string) ($p['status'] ?? ''),
                (string) ($p['detalhes'] ?? $p['desfecho'] ?? ''),
                implode(', ', array_filter($parts)),
            ];
        }

        $subtitulo = [];
        if ($aluno !== '') {
            $subtitulo[] = 'Estudante: '.$aluno;
        }
        if ($alunoId > 0) {
            $subtitulo[] = 'Aluno #'.$alunoId;
        }
        if ($atendente !== '') {
            $subtitulo[] = 'Atendente: '.$atendente;
        }
        if ($atendenteId > 0) {
            $subtitulo[] = 'Atendente #'.$atendenteId;
        }

        return \iEducar\Packages\BuritiExportacaoUnificada\Support\ExportacaoModulo::download(
            'Histórico de atendimentos',
            ['ID', 'Estudante', 'Data', 'Tipo', 'Atendente', 'Status', 'Detalhes', 'Participantes'],
            $linhas,
            'Atendimento ao estudante',
            strtolower(trim((string) $request->input('formato', 'pdf'))),
            $subtitulo !== [] ? implode(' · ', $subtitulo) : 'Todos os registros',
            null,
            'atendimento-historico',
        );
    }

    public function atenderFila(int $id): RedirectResponse
    {
        if (! EquipeAtendimento::podeRegistrar()) {
            return back()->with('erro', 'Sem permissão para atender — cadastre-se na equipe autorizada.');
        }
        $fila = PocRegistro::buscar($id);
        if ($fila === null || ! in_array($fila['tipo'], ['fila', 'alerta_busca_ativa'], true)) {
            return back()->with('erro', 'Item da fila não encontrado.');
        }
        $p = $fila['payload'];
        if (($p['status'] ?? '') === 'atendido' || ($p['status'] ?? '') === 'agendado') {
            return redirect('/atendimento-estudante/fila')->with('erro', 'Este item já saiu da fila.');
        }

        return redirect('/atendimento-estudante/registro?'.http_build_query([
            'fila_id' => $id,
            'aluno_id' => (int) ($p['aluno_id'] ?? 0),
            'aluno' => (string) ($p['aluno'] ?? $fila['titulo'] ?? ''),
            'motivo' => (string) ($p['motivo'] ?? ''),
            'alerta_id' => (int) ($p['alerta_id'] ?? 0),
        ]));
    }

    /**
     * Tira da fila e cria horário na agenda (aparece em /agenda).
     */
    public function agendarFila(Request $request, int $id): RedirectResponse
    {
        if (! EquipeAtendimento::podeRegistrar()) {
            return back()->with('erro', 'Sem permissão para agendar — cadastre-se na equipe autorizada.');
        }
        if (! PocRegistro::disponivel()) {
            return back()->with('erro', 'Schema atendimento.poc_registro ausente.');
        }

        $fila = PocRegistro::buscar($id);
        if ($fila === null || ! in_array($fila['tipo'], ['fila', 'alerta_busca_ativa'], true)) {
            return back()->with('erro', 'Item da fila não encontrado.');
        }

        $p = $fila['payload'];
        if (in_array((string) ($p['status'] ?? ''), ['atendido', 'agendado'], true)) {
            return redirect('/atendimento-estudante/fila')->with('erro', 'Este item já saiu da fila.');
        }

        $data = trim((string) $request->input('data', date('Y-m-d')));
        $horario = trim((string) $request->input('horario', ''));
        $sala = trim((string) $request->input('sala', ''));
        $motivo = trim((string) $request->input('motivo', (string) ($p['motivo'] ?? '')));
        $confirmado = $request->boolean('confirmado', true);

        if ($data === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            return back()->with('erro', 'Informe uma data válida (AAAA-MM-DD).');
        }
        if ($horario === '') {
            return back()->with('erro', 'Informe o horário do agendamento.');
        }
        // Aceita HH:MM ou HH:MM:SS vindos de <input type="time">
        if (preg_match('/^(\d{1,2}):(\d{2})(?::\d{2})?$/', $horario, $m)) {
            $horario = sprintf('%02d:%02d', (int) $m[1], (int) $m[2]);
        } else {
            return back()->with('erro', 'Horário inválido. Use o formato HH:MM.');
        }

        $alunoId = (int) ($p['aluno_id'] ?? 0);
        $aluno = trim((string) ($p['aluno'] ?? $fila['titulo'] ?? ''));
        if ($aluno === '') {
            $aluno = $alunoId > 0 ? 'Aluno #'.$alunoId : 'Estudante';
        }
        $escolaId = isset($p['escola_id']) ? (int) $p['escola_id'] : ($this->escolaDoAluno($alunoId) ?? $this->primeiraEscolaUsuario());

        if (EscopoEscola::restringeEscola() && ($escolaId === null || ! in_array($escolaId, EscopoEscola::escolasDoUsuario() ?? [], true))) {
            return back()->with('erro', 'Item fora das escolas vinculadas ao seu usuário.');
        }

        $agendaId = PocRegistro::gravar(
            'agenda',
            $aluno,
            $data.' '.$horario.($sala !== '' ? ' · '.$sala : ''),
            [
                'aluno_id' => $alunoId,
                'aluno' => $aluno,
                'data' => $data,
                'horario' => $horario,
                'sala' => $sala,
                'motivo' => $motivo !== '' ? $motivo : (string) ($p['motivo'] ?? 'Atendimento'),
                'confirmado' => $confirmado,
                'status' => Agendamento::STATUS_AGENDADO,
                'escola_id' => $escolaId,
                'fila_id' => $id,
                'prioridade' => FilaAtendimento::normalizarPrioridade((int) ($p['prioridade'] ?? 2)),
                'origem_fila' => (string) ($fila['tipo'] ?? 'fila'),
                'alerta_id' => (int) ($p['alerta_id'] ?? 0),
                'criado_em' => now()->toDateTimeString(),
                'agendado_por' => Auth::user()?->name ?? Auth::user()?->login ?? 'Usuário',
            ]
        );

        $p['status'] = 'agendado';
        $p['agenda_id'] = $agendaId;
        $p['agendado_em'] = now()->toDateTimeString();
        $p['agendado_para'] = $data.' '.$horario;
        PocRegistro::atualizar($id, $p, null, 'Agendado '.$data.' '.$horario);

        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\Notificador::class)) {
            \iEducar\Packages\BuritiLagunaAmbiente\Support\Notificador::paraProcesso(
                \iEducar\Packages\BuritiAtendimentoEstudante\Support\Processos::AGENDA,
                "Fila → agenda: {$aluno} em {$data} às {$horario}".($motivo !== '' ? " — {$motivo}" : '').'.',
                '/atendimento-estudante/agenda',
                $escolaId,
            );
        }

        return redirect('/atendimento-estudante/agenda')
            ->with('ok', "{$aluno} agendado para {$data} às {$horario}. Saiu da fila e aparece na agenda.");
    }

    public function equipe(): View
    {
        $membros = EquipeAtendimento::listar();
        $jaNaEquipe = collect($membros)
            ->filter(static fn ($m) => ! empty($m['ativo']))
            ->pluck('user_id')
            ->map(static fn ($id) => (int) $id)
            ->all();

        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\UsuariosSelecionaveis::class)) {
            $usuarios = collect(\iEducar\Packages\BuritiLagunaAmbiente\Support\UsuariosSelecionaveis::paraSelect(
                Auth::user(),
                [
                    \iEducar\Packages\BuritiAtendimentoEstudante\Support\Processos::EQUIPE,
                    \iEducar\Packages\BuritiAtendimentoEstudante\Support\Processos::REGISTRO,
                    \iEducar\Packages\BuritiAtendimentoEstudante\Support\Processos::PAINEL,
                ],
            ))
                ->reject(static fn (array $u) => in_array((int) $u['id'], $jaNaEquipe, true))
                ->values()
                ->all();
        } else {
            $usuarios = [];
            try {
                $usuarios = User::query()
                    ->with('employee')
                    ->limit(200)
                    ->get()
                    ->filter(static function ($u) use ($jaNaEquipe): bool {
                        if (in_array((int) $u->getKey(), $jaNaEquipe, true)) {
                            return false;
                        }
                        try {
                            return method_exists($u, 'isActive') ? $u->isActive() : (bool) ($u->ativo ?? true);
                        } catch (Throwable) {
                            return true;
                        }
                    })
                    ->map(static fn ($u): array => [
                        'id' => (int) $u->getKey(),
                        'nome' => (string) ($u->name ?? $u->login ?? '#'),
                        'login' => (string) ($u->login ?? ''),
                        'meta' => (string) ($u->login ?? ''),
                    ])
                    ->sortBy('nome')
                    ->values()
                    ->all();
            } catch (Throwable) {
                $usuarios = [];
            }
        }

        return view('atendimento::equipe', [
            'membros' => $membros,
            'usuarios' => $usuarios,
            'papeis' => EquipeAtendimento::PAPEIS,
            'escopoEscola' => $this->rotuloEscopo(),
            'podeRegistrar' => EquipeAtendimento::podeRegistrar(),
        ]);
    }

    public function salvarEquipe(Request $request): RedirectResponse
    {
        try {
            if (method_exists(Auth::user(), 'isSchooling') && Auth::user()->isSchooling()
                && ! (method_exists(Auth::user(), 'isAdmin') && Auth::user()->isAdmin())) {
                // Escola pode incluir equipe da própria unidade
            }
            EquipeAtendimento::adicionar(
                (int) $request->input('user_id', 0),
                (string) $request->input('papel', 'outro'),
                $this->primeiraEscolaUsuario(),
            );
        } catch (Throwable $e) {
            return back()->with('erro', $e->getMessage());
        }

        return redirect('/atendimento-estudante/equipe')->with('ok', 'Profissional incluído na equipe autorizada.');
    }

    public function removerEquipe(int $id): RedirectResponse
    {
        try {
            EquipeAtendimento::remover($id);
        } catch (Throwable $e) {
            return back()->with('erro', $e->getMessage());
        }

        return redirect('/atendimento-estudante/equipe')->with('ok', 'Membro desativado na equipe.');
    }

    /**
     * @return list<array{id:int,aluno:string,motivo:string,prioridade:int,criado_em:string,escola_id?:?int}>
     */
    private function carregarFila(): array
    {
        $out = [];
        foreach (['fila', 'alerta_busca_ativa'] as $tipoFila) {
            if (PocRegistro::contar($tipoFila) === 0) {
                continue;
            }
            foreach ($this->filtrarPorEscola(PocRegistro::listar($tipoFila)) as $r) {
                $p = $r['payload'];
                if (in_array((string) ($p['status'] ?? ''), ['atendido', 'agendado', 'cancelado'], true)) {
                    continue;
                }
                $out[] = [
                    'id' => $r['id'],
                    'aluno' => (string) ($p['aluno'] ?? $r['titulo']),
                    'motivo' => (string) ($p['motivo'] ?? ($tipoFila === 'alerta_busca_ativa' ? 'Busca ativa' : '—')),
                    'prioridade' => FilaAtendimento::normalizarPrioridade(
                        (int) ($p['prioridade'] ?? ($tipoFila === 'alerta_busca_ativa' ? 4 : 2))
                    ),
                    'criado_em' => (string) ($p['criado_em'] ?? ($r['created_at'] ?? '')),
                    'escola_id' => isset($p['escola_id']) ? (int) $p['escola_id'] : null,
                    'aluno_id' => (int) ($p['aluno_id'] ?? 0),
                    'alerta_id' => (int) ($p['alerta_id'] ?? 0),
                    'origem' => $tipoFila === 'alerta_busca_ativa' ? 'busca_ativa' : 'fila',
                ];
            }
        }
        if ($out !== []) {
            return $out;
        }

        if (! (bool) config('atendimento.seed_demo_se_vazio', true) || EscopoEscola::restringeEscola()) {
            return [];
        }

        return [
            ['id' => 1, 'aluno' => 'João Pedro', 'motivo' => 'Acolhimento', 'prioridade' => 5, 'criado_em' => '2026-11-24 08:10', 'origem' => 'fila'],
            ['id' => 2, 'aluno' => 'Maria Clara', 'motivo' => 'Orientação', 'prioridade' => 2, 'criado_em' => '2026-11-24 08:05', 'origem' => 'fila'],
            ['id' => 3, 'aluno' => 'Lucas Silva', 'motivo' => 'Mediação', 'prioridade' => 4, 'criado_em' => '2026-11-24 08:20', 'origem' => 'fila'],
            ['id' => 4, 'aluno' => 'Ana Beatriz', 'motivo' => 'Encaminhamento', 'prioridade' => 1, 'criado_em' => '2026-11-24 07:55', 'origem' => 'fila'],
            ['id' => 5, 'aluno' => 'Pedro Alves', 'motivo' => 'Busca ativa — faltas', 'prioridade' => 4, 'criado_em' => '2026-11-24 07:40', 'origem' => 'busca_ativa'],
        ];
    }

    /**
     * @return list<array{id:int,nome:string}>
     */
    private function alunosReais(): array
    {
        if (! (bool) config('atendimento.usar_alunos_nucleo', true)) {
            return [];
        }
        if (! Schema::hasTable('pmieducar.aluno') || ! Schema::hasTable('cadastro.pessoa') || ! Schema::hasTable('pmieducar.matricula')) {
            return [];
        }

        $escolas = EscopoEscola::escolasDoUsuario();

        try {
            $query = DB::table('pmieducar.aluno')
                ->join('cadastro.pessoa', 'cadastro.pessoa.idpes', '=', 'pmieducar.aluno.ref_idpes')
                ->join('pmieducar.matricula', 'pmieducar.matricula.ref_cod_aluno', '=', 'pmieducar.aluno.cod_aluno')
                ->where('pmieducar.aluno.ativo', 1)
                ->where('pmieducar.matricula.ativo', 1)
                ->whereIn('pmieducar.matricula.aprovado', [1, 2, 3, 12, 13, 14]); // cursando / em andamento

            if ($escolas !== null) {
                if ($escolas === []) {
                    return [];
                }
                $query->whereIn('pmieducar.matricula.ref_ref_cod_escola', $escolas);
            }

            return $query
                ->orderBy('cadastro.pessoa.nome')
                ->limit(200)
                ->distinct()
                ->get(['pmieducar.aluno.cod_aluno as id', 'cadastro.pessoa.nome as nome'])
                ->map(static fn ($r): array => ['id' => (int) $r->id, 'nome' => (string) $r->nome])
                ->all();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @param  list<array{id:int,tipo:string,titulo:string,meta:?string,payload:array<string,mixed>,created_at:?string}>  $regs
     * @return list<array{id:int,tipo:string,titulo:string,meta:?string,payload:array<string,mixed>,created_at:?string}>
     */
    private function filtrarPorEscola(array $regs): array
    {
        $escolas = EscopoEscola::escolasDoUsuario();
        if ($escolas === null) {
            return $regs;
        }
        if ($escolas === []) {
            return [];
        }

        return array_values(array_filter($regs, static function (array $r) use ($escolas): bool {
            $escolaId = $r['payload']['escola_id'] ?? null;
            if ($escolaId === null || $escolaId === '') {
                // Sem escola no payload: esconde de usuário escolar (evita vazamento de demo/rede).
                return false;
            }

            return in_array((int) $escolaId, $escolas, true);
        }));
    }

    private function escolaDoAluno(int $alunoId): ?int
    {
        if ($alunoId <= 0 || ! Schema::hasTable('pmieducar.matricula')) {
            return null;
        }
        try {
            $cod = DB::table('pmieducar.matricula')
                ->where('ref_cod_aluno', $alunoId)
                ->where('ativo', 1)
                ->orderByDesc('ano')
                ->orderByDesc('cod_matricula')
                ->value('ref_ref_cod_escola');

            return $cod !== null ? (int) $cod : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function matriculaDoAluno(int $alunoId): ?int
    {
        if ($alunoId <= 0 || ! Schema::hasTable('pmieducar.matricula')) {
            return null;
        }
        try {
            $cod = DB::table('pmieducar.matricula')
                ->where('ref_cod_aluno', $alunoId)
                ->where('ativo', 1)
                ->orderByDesc('ano')
                ->orderByDesc('cod_matricula')
                ->value('cod_matricula');

            return $cod !== null ? (int) $cod : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function primeiraEscolaUsuario(): ?int
    {
        $escolas = EscopoEscola::escolasDoUsuario();
        if ($escolas === null) {
            return null;
        }

        return $escolas[0] ?? null;
    }

    private function rotuloEscopo(): ?string
    {
        $escolas = EscopoEscola::escolasDoUsuario();
        if ($escolas === null) {
            return null;
        }
        if ($escolas === []) {
            return 'sem escola vinculada';
        }
        if (! Schema::hasTable('pmieducar.escola') || ! Schema::hasTable('cadastro.juridica')) {
            return count($escolas) === 1 ? 'escola #'.$escolas[0] : count($escolas).' escolas';
        }
        try {
            $nomes = DB::table('pmieducar.escola')
                ->join('cadastro.juridica', 'cadastro.juridica.idpes', '=', 'pmieducar.escola.ref_idpes')
                ->whereIn('pmieducar.escola.cod_escola', $escolas)
                ->orderBy('cadastro.juridica.fantasia')
                ->limit(3)
                ->pluck('cadastro.juridica.fantasia')
                ->all();
        } catch (\Throwable) {
            return count($escolas).' escola(s)';
        }

        return $nomes !== [] ? implode(', ', $nomes) : (count($escolas).' escola(s)');
    }

    /** @return array<string, string> */
    private function tiposAtendimento(): array
    {
        return [
            'acolhimento' => 'Acolhimento',
            'orientacao' => 'Orientação',
            'mediacao' => 'Mediação de conflitos',
            'encaminhamento' => 'Encaminhamento',
            'acompanhamento' => 'Acompanhamento',
            'outro' => 'Outro',
        ];
    }

    /**
     * @return list<array{user_id:int,nome:string,papel:string}>
     */
    private function participantesDoRequest(Request $request): array
    {
        $raw = $request->input('participantes', []);
        if (is_string($raw)) {
            $raw = preg_split('/[\n,;]+/', $raw) ?: [];
        }
        $lista = RegistroAtendimento::normalizarParticipantes(is_array($raw) ? $raw : []);

        $idsEquipe = array_map('intval', (array) $request->input('participantes_equipe', []));
        if ($idsEquipe !== []) {
            foreach (EquipeAtendimento::listar() as $m) {
                if (! in_array((int) ($m['user_id'] ?? 0), $idsEquipe, true)) {
                    continue;
                }
                $lista[] = [
                    'user_id' => (int) $m['user_id'],
                    'nome' => (string) ($m['nome'] ?? ''),
                    'papel' => (string) ($m['papel_rotulo'] ?? 'Participante'),
                ];
            }
        }

        $externos = trim((string) $request->input('participantes_texto', ''));
        if ($externos !== '') {
            foreach (preg_split('/[\n,;]+/', $externos) ?: [] as $nome) {
                $nome = trim($nome);
                if ($nome !== '') {
                    $lista[] = ['user_id' => 0, 'nome' => $nome, 'papel' => 'Participante'];
                }
            }
        }

        return RegistroAtendimento::normalizarParticipantes($lista);
    }

    /**
     * @param  array{id:int,tipo:string,titulo:string,meta:?string,payload:array<string,mixed>,created_at:?string}  $reg
     */
    private function registroNoEscopo(array $reg): bool
    {
        return $this->filtrarPorEscola([$reg]) !== [];
    }
}
