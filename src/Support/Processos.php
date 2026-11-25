<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Support;

final class Processos
{
    public const int RAIZ = 881600;
    public const int PAINEL = 881601;
    public const int FILA = 881602;
    public const int AGENDA = 881603;
    public const int REGISTRO = 881604;

    public const int EQUIPE = 881605;

    public const int HISTORICO = 881606;

    /** @return array<int, string> */
    public static function titulos(): array
    {
        return [
            self::RAIZ => 'Atendimento ao estudante',
            self::PAINEL => 'Painel',
            self::FILA => 'Fila',
            self::AGENDA => 'Agenda',
            self::REGISTRO => 'Registros',
            self::EQUIPE => 'Equipe autorizada',
            self::HISTORICO => 'Histórico',
        ];
    }
}
