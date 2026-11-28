<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Support;

final class MenuFluxo
{
    /**
     * @param  array<string, bool>  $permite
     * @return list<array{nome:string,itens:list<array{rotulo:string,url:string,icone:string,chave:string}>}>
     */
    public static function grupos(array $permite): array
    {
        $item = static function (string $chave, string $rotulo, string $url, string $icone) use ($permite): ?array {
            if (! ($permite[$chave] ?? true)) {
                return null;
            }

            return compact('chave', 'rotulo', 'url', 'icone');
        };
        $filtrar = static fn (array $itens): array => array_values(array_filter($itens));

        return array_values(array_filter([
            [
                'nome' => 'Operação',
                'itens' => $filtrar([
                    $item('painel', 'Início', '/atendimento-estudante', 'fa-th-large'),
                    $item('agenda', 'Agenda', '/atendimento-estudante/agenda', 'fa-calendar'),
                    $item('fila', 'Fila', '/atendimento-estudante/fila', 'fa-users'),
                    $item('registro', 'Atender', '/atendimento-estudante/registro', 'fa-handshake-o'),
                ]),
            ],
            [
                'nome' => 'Consultas',
                'itens' => $filtrar([
                    $item('historico', 'Histórico', '/atendimento-estudante/historico', 'fa-history'),
                ]),
            ],
            [
                'nome' => 'Equipe',
                'itens' => $filtrar([
                    $item('equipe', 'Equipe', '/atendimento-estudante/equipe', 'fa-id-badge'),
                    $item('config', 'Configuração', '/configuracoes/modulos?modulo=atendimento', 'fa-cog'),
                ]),
            ],
        ], static fn (array $g): bool => $g['itens'] !== []));
    }
}
