<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Services;

final class Agendamento
{
    public const STATUS_AGENDADO = 'agendado';

    public const STATUS_EM_ATENDIMENTO = 'em_atendimento';

    public const STATUS_FINALIZADO = 'finalizado';

    public const STATUS_CANCELADO = 'cancelado';

    public static function encaixe(string $inicio, string $fim, array $ocupados): bool
    {
        foreach ($ocupados as $o) {
            if ($inicio < $o['fim'] && $o['inicio'] < $fim) {
                return false;
            }
        }

        return strcmp($inicio, $fim) < 0;
    }

    public static function rotuloStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_EM_ATENDIMENTO => 'Em atendimento',
            self::STATUS_FINALIZADO => 'Finalizado',
            self::STATUS_CANCELADO => 'Cancelado',
            default => 'Agendado',
        };
    }

    public static function tomStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_FINALIZADO => 'ok',
            self::STATUS_EM_ATENDIMENTO => 'warn',
            self::STATUS_CANCELADO => 'fail',
            default => 'ok',
        };
    }
}
