<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fila/registros de atendimento em várias situações, com atores distintos.
 */
final class AtendimentoDemoService
{
    public const DEMO_TAG = 'laguna-carga-v1';

    /**
     * @return array{fila:int,registros:int,equipe:int,pulado:bool,mensagem:string}
     */
    public function executar(bool $force = false): array
    {
        $vazio = ['fila' => 0, 'registros' => 0, 'equipe' => 0, 'pulado' => false, 'mensagem' => ''];

        if (! PocRegistro::disponivel()) {
            $vazio['mensagem'] = 'schema atendimento ausente';

            return $vazio;
        }

        if (! $force && $this->jaPovoado()) {
            $vazio['pulado'] = true;
            $vazio['mensagem'] = 'já povoado (use --force)';

            return $vazio;
        }

        if ($force) {
            $this->limparDemo();
        }

        $equipe = $this->garantirEquipe();
        $fila = $this->semearFila();
        $registros = $this->semearRegistros();

        return [
            'fila' => $fila,
            'registros' => $registros,
            'equipe' => $equipe,
            'pulado' => false,
            'mensagem' => "equipe={$equipe} fila={$fila} registros={$registros}",
        ];
    }

    private function jaPovoado(): bool
    {
        foreach (PocRegistro::listar('fila', 30) as $r) {
            if (($r['payload']['demo'] ?? null) === self::DEMO_TAG) {
                return true;
            }
        }

        return false;
    }

    private function limparDemo(): void
    {
        foreach (['fila', 'registro', 'equipe', 'alerta_busca_ativa'] as $tipo) {
            foreach (PocRegistro::listar($tipo, 500) as $r) {
                if (($r['payload']['demo'] ?? null) === self::DEMO_TAG) {
                    DB::table(PocRegistro::TABELA)->where('id', $r['id'])->delete();
                }
            }
        }
    }

    private function garantirEquipe(): int
    {
        if (PocRegistro::contar('equipe') > 0) {
            return 0;
        }
        $n = 0;
        foreach ([
            ['Atendente Estudante', 'acolhimento', 'escola'],
            ['Coordenadora Pedagógica', 'pedagogico', 'escola'],
            ['Analista SME Atendimento', 'rede', 'sme'],
        ] as [$nome, $papel, $escopo]) {
            PocRegistro::gravar('equipe', $nome, $papel, [
                'nome' => $nome,
                'papel' => $papel,
                'escopo' => $escopo,
                'ativo' => true,
                'demo' => self::DEMO_TAG,
            ]);
            $n++;
        }

        return $n;
    }

    private function semearFila(): int
    {
        $alunos = $this->nomesAlunos(8);
        $cenarios = [
            ['status' => 'fila', 'prioridade' => 5, 'motivo' => 'Acolhimento — primeira vez', 'ator' => 'Atendente Estudante'],
            ['status' => 'fila', 'prioridade' => 3, 'motivo' => 'Orientação sobre frequência', 'ator' => 'Coordenadora Pedagógica'],
            ['status' => 'em_atendimento', 'prioridade' => 4, 'motivo' => 'Mediação familiar', 'ator' => 'Atendente Estudante'],
            ['status' => 'em_atendimento', 'prioridade' => 5, 'motivo' => 'Encaminhamento busca ativa', 'ator' => 'Analista SME Atendimento'],
            ['status' => 'aguardando', 'prioridade' => 2, 'motivo' => 'Aguardando documentos do responsável', 'ator' => 'Atendente Estudante'],
            ['status' => 'concluido', 'prioridade' => 1, 'motivo' => 'Orientação concluída', 'ator' => 'Coordenadora Pedagógica'],
            ['status' => 'encaminhado', 'prioridade' => 4, 'motivo' => 'Encaminhado ao conselho tutelar', 'ator' => 'Analista SME Atendimento'],
            ['status' => 'cancelado', 'prioridade' => 1, 'motivo' => 'Demanda duplicada', 'ator' => 'Atendente Estudante'],
        ];

        $n = 0;
        foreach ($cenarios as $i => $c) {
            $aluno = $alunos[$i % count($alunos)];
            PocRegistro::gravar('fila', $aluno.' · '.$c['status'], $c['motivo'], [
                'aluno' => $aluno,
                'status' => $c['status'],
                'prioridade' => $c['prioridade'],
                'motivo' => $c['motivo'],
                'responsavel' => $c['ator'],
                'criado_em' => now()->subHours(20 - $i)->toDateTimeString(),
                'demo' => self::DEMO_TAG,
            ]);
            $n++;
        }

        return $n;
    }

    private function semearRegistros(): int
    {
        $n = 0;
        foreach ([
            ['Acolhida inicial', 'Atendente Estudante', 'concluido'],
            ['Reunião com responsável', 'Coordenadora Pedagógica', 'concluido'],
            ['Encaminhamento rede de proteção', 'Analista SME Atendimento', 'encaminhado'],
        ] as [$titulo, $ator, $status]) {
            PocRegistro::gravar('registro', $titulo, $ator, [
                'titulo' => $titulo,
                'responsavel' => $ator,
                'status' => $status,
                'resumo' => 'Registro demo · regras de acolhimento e encaminhamento',
                'em' => now()->subDays($n + 1)->toIso8601String(),
                'demo' => self::DEMO_TAG,
            ]);
            $n++;
        }

        return $n;
    }

    /** @return list<string> */
    private function nomesAlunos(int $limite): array
    {
        try {
            if (! Schema::hasTable('pmieducar.aluno')) {
                return ['Aluno Demo 1', 'Aluno Demo 2', 'Aluno Demo 3'];
            }
            $rows = DB::table('pmieducar.aluno as a')
                ->join('cadastro.pessoa as p', 'p.idpes', '=', 'a.ref_idpes')
                ->where('a.ativo', 1)
                ->orderBy('a.cod_aluno')
                ->limit($limite)
                ->pluck('p.nome');
            $nomes = $rows->map(fn ($n) => (string) $n)->filter()->values()->all();

            return $nomes !== [] ? $nomes : ['Aluno Demo 1', 'Aluno Demo 2'];
        } catch (\Throwable) {
            return ['Aluno Demo 1', 'Aluno Demo 2'];
        }
    }
}
