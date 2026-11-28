<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Services;

final class FilaAtendimento
{
    public const PRIORIDADE_MIN = 1;

    public const PRIORIDADE_MAX = 5;

    /** @return array<int, string> */
    public static function rotulosPrioridade(): array
    {
        return [
            1 => 'Baixa',
            2 => 'Média',
            3 => 'Alta',
            4 => 'Urgente',
            5 => 'Crítica',
        ];
    }

    public static function rotuloPrioridade(int $prioridade): string
    {
        return self::rotulosPrioridade()[$prioridade] ?? ('P'.$prioridade);
    }

    public static function tomPrioridade(int $prioridade): string
    {
        return match (true) {
            $prioridade >= 5 => 'critica',
            $prioridade >= 4 => 'urgente',
            $prioridade >= 3 => 'alta',
            $prioridade >= 2 => 'media',
            default => 'baixa',
        };
    }

    public static function normalizarPrioridade(int $prioridade): int
    {
        return max(self::PRIORIDADE_MIN, min(self::PRIORIDADE_MAX, $prioridade));
    }

    /**
     * Ordena pelos mais severos primeiro; empate pelo horário de entrada (mais antigo primeiro).
     *
     * @param  list<array{id?:int,prioridade?:int,criado_em?:string}>  $itens
     * @return list<array{id?:int,prioridade?:int,criado_em?:string}>
     */
    public static function ordenar(array $itens): array
    {
        usort($itens, static function (array $a, array $b): int {
            $pa = (int) ($a['prioridade'] ?? 0);
            $pb = (int) ($b['prioridade'] ?? 0);
            if ($pa !== $pb) {
                return $pb <=> $pa;
            }

            return strcmp((string) ($a['criado_em'] ?? ''), (string) ($b['criado_em'] ?? ''));
        });

        return $itens;
    }

    /**
     * Filtra e reordena — os mais severos continuam no topo do resultado filtrado.
     *
     * @param  list<array<string, mixed>>  $itens
     * @param  array{q?:string,prioridade?:int|string,min_prioridade?:int|string,origem?:string}  $filtros
     * @return list<array<string, mixed>>
     */
    public static function filtrar(array $itens, array $filtros = []): array
    {
        $q = mb_strtolower(trim((string) ($filtros['q'] ?? '')));
        $prioridade = (int) ($filtros['prioridade'] ?? 0);
        $min = (int) ($filtros['min_prioridade'] ?? 0);
        $origem = trim((string) ($filtros['origem'] ?? ''));

        $filtrados = array_values(array_filter($itens, static function (array $item) use ($q, $prioridade, $min, $origem): bool {
            $p = (int) ($item['prioridade'] ?? 0);
            if ($prioridade > 0 && $p !== $prioridade) {
                return false;
            }
            if ($min > 0 && $p < $min) {
                return false;
            }
            if ($origem !== '' && (string) ($item['origem'] ?? 'fila') !== $origem) {
                return false;
            }
            if ($q === '') {
                return true;
            }
            $hay = mb_strtolower(trim(
                (string) ($item['aluno'] ?? '').' '.
                (string) ($item['motivo'] ?? '').' '.
                (string) ($item['origem'] ?? '')
            ));

            return str_contains($hay, $q);
        }));

        return self::ordenar($filtrados);
    }

    /**
     * Itens mais severos (P4+) para manter visíveis mesmo com filtros ativos.
     *
     * @param  list<array<string, mixed>>  $itens
     * @return list<array<string, mixed>>
     */
    public static function maisSeveros(array $itens, int $minPrioridade = 4, int $limite = 5): array
    {
        $ordenados = self::ordenar($itens);
        $severos = array_values(array_filter(
            $ordenados,
            static fn (array $item): bool => (int) ($item['prioridade'] ?? 0) >= $minPrioridade
        ));

        return array_slice($severos, 0, max(1, $limite));
    }

    /**
     * @param  list<array<string, mixed>>  $itens
     * @return array{total:int,critica:int,urgente:int,alta:int,media:int,baixa:int}
     */
    public static function resumoSeveridade(array $itens): array
    {
        $resumo = ['total' => count($itens), 'critica' => 0, 'urgente' => 0, 'alta' => 0, 'media' => 0, 'baixa' => 0];
        foreach ($itens as $item) {
            $tom = self::tomPrioridade((int) ($item['prioridade'] ?? 0));
            if (isset($resumo[$tom])) {
                $resumo[$tom]++;
            }
        }

        return $resumo;
    }
}
