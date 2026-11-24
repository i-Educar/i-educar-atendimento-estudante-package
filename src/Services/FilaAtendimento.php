<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Services;

final class FilaAtendimento
{
    /** @param list<array{id:int,prioridade:int,criado_em:string}> $itens */
    public static function ordenar(array $itens): array {
        usort($itens, function($a,$b){
            if ($a['prioridade'] !== $b['prioridade']) return $b['prioridade'] <=> $a['prioridade'];
            return strcmp($a['criado_em'],$b['criado_em']);
        });
        return $itens;
    }
}
