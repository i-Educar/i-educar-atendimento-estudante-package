<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Support;

final class Identidade
{
    public const COR = '#9b2c2c';
    public const DESTAQUE = '#c0392b';
    public const COR_CLARA = '#fdeceb';
    public const ICONE = 'fa-handshake-o';
    public const NOME = 'Atendimento ao estudante';

    public const DESCRICAO = 'Fila, agenda e registro de acolhimento';

    /** @return array{cor:string,destaque:string,clara:string,icone:string,nome:string,descricao:string} */
    public static function tokens(): array
    {
        return [
            'cor' => self::COR,
            'destaque' => self::DESTAQUE,
            'clara' => self::COR_CLARA,
            'icone' => self::ICONE,
            'nome' => self::NOME,
            'descricao' => self::DESCRICAO,
        ];
    }
}
