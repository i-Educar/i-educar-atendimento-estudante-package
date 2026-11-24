<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Services;

final class Agendamento
{
    public static function encaixe(string $inicio, string $fim, array $ocupados): bool {
        foreach ($ocupados as $o) {
            if ($inicio < $o['fim'] && $o['inicio'] < $fim) return false;
        }
        return strcmp($inicio,$fim) < 0;
    }
}
