<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Support;

final class Identidade
{
    public const COR = '#e5332a';
    public const DESTAQUE = '#ff4b3e';
    public const COR_CLARA = '#fdeceb';
    public const ICONE = 'fa-handshake-o';
    public const NOME = 'Atendimento';

    public const DESCRICAO = 'Fila, agenda e acolhimento do estudante';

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
