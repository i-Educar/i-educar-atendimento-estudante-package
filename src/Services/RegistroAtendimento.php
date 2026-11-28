<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Services;

/**
 * Ciclo do atendimento: abrir a partir de agenda/fila → registrar → finalizar.
 */
final class RegistroAtendimento
{
    public const STATUS_ANDAMENTO = 'em_andamento';

    public const STATUS_FINALIZADO = 'finalizado';

    public const STATUS_ENCAMINHADO = 'encaminhado';

    /**
     * @param  array<string,mixed>  $dados
     */
    public static function abrir(array $dados): int
    {
        $status = (string) ($dados['status'] ?? self::STATUS_FINALIZADO);
        if (! in_array($status, [self::STATUS_ANDAMENTO, self::STATUS_FINALIZADO, self::STATUS_ENCAMINHADO], true)) {
            $status = self::STATUS_FINALIZADO;
        }

        $participantes = self::normalizarParticipantes($dados['participantes'] ?? []);
        if ($participantes === [] && ! empty($dados['atendente'])) {
            $participantes[] = [
                'user_id' => (int) ($dados['atendente_id'] ?? 0),
                'nome' => (string) $dados['atendente'],
                'papel' => (string) ($dados['papel'] ?? 'Atendente'),
            ];
        }

        $payload = [
            'aluno_id' => (int) ($dados['aluno_id'] ?? 0),
            'aluno' => (string) ($dados['aluno'] ?? ''),
            'motivo' => (string) ($dados['motivo'] ?? ''),
            'tipo' => (string) ($dados['tipo'] ?? 'outro'),
            'detalhes' => (string) ($dados['detalhes'] ?? $dados['desfecho'] ?? ''),
            'desfecho' => (string) ($dados['desfecho'] ?? $dados['detalhes'] ?? ''),
            'status' => $status,
            'encaminhamento' => $dados['encaminhamento'] ?? null,
            'escola_id' => $dados['escola_id'] ?? null,
            'atendente_id' => (int) ($dados['atendente_id'] ?? 0) ?: null,
            'atendente' => (string) ($dados['atendente'] ?? ''),
            'papel' => $dados['papel'] ?? null,
            'participantes' => $participantes,
            'fila_id' => ! empty($dados['fila_id']) ? (int) $dados['fila_id'] : null,
            'agenda_id' => ! empty($dados['agenda_id']) ? (int) $dados['agenda_id'] : null,
            'quando' => now()->toDateTimeString(),
            'finalizado_em' => $status === self::STATUS_FINALIZADO || $status === self::STATUS_ENCAMINHADO
                ? now()->toDateTimeString()
                : null,
            'anexos' => is_array($dados['anexos'] ?? null) ? $dados['anexos'] : [],
            'devolutiva_escola' => $dados['devolutiva_escola'] ?? null,
            'acompanhante' => self::normalizarAcompanhante($dados['acompanhante'] ?? []),
            'matricula_id' => ! empty($dados['matricula_id']) ? (int) $dados['matricula_id'] : null,
            'alerta_id' => ! empty($dados['alerta_id']) ? (int) $dados['alerta_id'] : null,
        ];

        $id = PocRegistro::gravar(
            'registro',
            (string) $payload['aluno'],
            (string) ($payload['tipo'] ?: $payload['motivo']),
            $payload
        );

        if (! empty($payload['fila_id'])) {
            self::vincularOrigem((int) $payload['fila_id'], 'fila', $id, 'atendido');
        }
        if (! empty($payload['agenda_id'])) {
            self::vincularOrigem((int) $payload['agenda_id'], 'agenda', $id, 'finalizado');
        }

        return $id;
    }

    public static function finalizar(int $id, ?string $desfechoExtra = null): bool
    {
        $reg = PocRegistro::buscar($id);
        if ($reg === null || $reg['tipo'] !== 'registro') {
            return false;
        }

        $p = $reg['payload'];
        $p['status'] = self::STATUS_FINALIZADO;
        $p['finalizado_em'] = now()->toDateTimeString();
        if ($desfechoExtra !== null && trim($desfechoExtra) !== '') {
            $p['desfecho'] = trim(($p['desfecho'] ?? '')."\n".$desfechoExtra);
            $p['detalhes'] = $p['desfecho'];
        }

        $ok = PocRegistro::atualizar($id, $p, null, 'Finalizado');
        if ($ok && ! empty($p['agenda_id'])) {
            self::vincularOrigem((int) $p['agenda_id'], 'agenda', $id, 'finalizado');
        }

        return $ok;
    }

    /**
     * @param  list<array{id:int,tipo:string,titulo:string,meta:?string,payload:array<string,mixed>,created_at:?string}>  $regs
     * @return list<array{id:int,tipo:string,titulo:string,meta:?string,payload:array<string,mixed>,created_at:?string}>
     */
    public static function filtrarHistorico(array $regs, ?string $aluno = null, ?string $atendente = null, ?int $atendenteId = null, ?int $alunoId = null): array
    {
        $aluno = $aluno !== null ? mb_strtolower(trim($aluno)) : null;
        $atendente = $atendente !== null ? mb_strtolower(trim($atendente)) : null;

        return array_values(array_filter($regs, static function (array $r) use ($aluno, $atendente, $atendenteId, $alunoId): bool {
            $p = $r['payload'];
            if ($alunoId !== null && $alunoId > 0 && (int) ($p['aluno_id'] ?? 0) !== $alunoId) {
                return false;
            }
            if ($atendenteId !== null && $atendenteId > 0) {
                $ids = [(int) ($p['atendente_id'] ?? 0)];
                foreach ($p['participantes'] ?? [] as $part) {
                    $ids[] = (int) ($part['user_id'] ?? 0);
                }
                if (! in_array($atendenteId, $ids, true)) {
                    return false;
                }
            }
            if ($aluno !== null && $aluno !== '') {
                $nome = mb_strtolower((string) ($p['aluno'] ?? $r['titulo'] ?? ''));
                if (! str_contains($nome, $aluno)) {
                    return false;
                }
            }
            if ($atendente !== null && $atendente !== '') {
                $nomes = [mb_strtolower((string) ($p['atendente'] ?? ''))];
                foreach ($p['participantes'] ?? [] as $part) {
                    $nomes[] = mb_strtolower((string) ($part['nome'] ?? ''));
                }
                $hit = false;
                foreach ($nomes as $n) {
                    if ($n !== '' && str_contains($n, $atendente)) {
                        $hit = true;
                        break;
                    }
                }
                if (! $hit) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @return list<string>
     */
    public static function grausParentesco(): array
    {
        return [
            'mãe',
            'pai',
            'avó',
            'avô',
            'tia',
            'tio',
            'irmã',
            'irmão',
            'madrasta',
            'padrasto',
            'responsável legal',
            'cuidador(a)',
            'outro',
        ];
    }

    /**
     * @param  mixed  $raw
     * @return array{nome:string,documento:string,parentesco:string}|null
     */
    public static function normalizarAcompanhante(mixed $raw): ?array
    {
        if (! is_array($raw)) {
            return null;
        }
        $nome = trim((string) ($raw['nome'] ?? ''));
        $documento = preg_replace('/\s+/', '', (string) ($raw['documento'] ?? '')) ?? '';
        $parentesco = trim((string) ($raw['parentesco'] ?? ''));
        if ($nome === '' && $documento === '' && $parentesco === '') {
            return null;
        }

        return [
            'nome' => $nome,
            'documento' => $documento,
            'parentesco' => $parentesco,
        ];
    }

    /**
     * @param  mixed  $raw
     * @return list<array{user_id:int,nome:string,papel:string}>
     */
    public static function normalizarParticipantes(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }
        $out = [];
        foreach ($raw as $item) {
            if (is_string($item)) {
                $nome = trim($item);
                if ($nome !== '') {
                    $out[] = ['user_id' => 0, 'nome' => $nome, 'papel' => 'Participante'];
                }
                continue;
            }
            if (! is_array($item)) {
                continue;
            }
            $nome = trim((string) ($item['nome'] ?? ''));
            if ($nome === '') {
                continue;
            }
            $out[] = [
                'user_id' => (int) ($item['user_id'] ?? 0),
                'nome' => $nome,
                'papel' => (string) ($item['papel'] ?? 'Participante'),
            ];
        }

        return $out;
    }

    private static function vincularOrigem(int $origemId, string $tipoEsperado, int $registroId, string $status): void
    {
        $origem = PocRegistro::buscar($origemId);
        if ($origem === null) {
            return;
        }
        $tiposOk = $tipoEsperado === 'fila'
            ? ['fila', 'alerta_busca_ativa']
            : [$tipoEsperado];
        if (! in_array($origem['tipo'], $tiposOk, true)) {
            return;
        }
        $p = $origem['payload'];
        $p['status'] = $status;
        $p['registro_id'] = $registroId;
        $p['atendido_em'] = now()->toDateTimeString();
        if ($tipoEsperado === 'agenda') {
            $p['finalizado'] = $status === 'finalizado';
        }
        PocRegistro::atualizar($origemId, $p, null, ucfirst($status));
    }
}
