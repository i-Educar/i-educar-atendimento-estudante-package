<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Services;

use App\User;
use Illuminate\Support\Facades\Auth;

/**
 * Usuários autorizados a registrar atendimentos (equipe da sala de acolhimento).
 */
final class EquipeAtendimento
{
    public const string TIPO = 'equipe';

    /** @var list<string> */
    public const array PAPEIS = [
        'orientador' => 'Orientador(a) educacional',
        'psicologo' => 'Psicólogo(a)',
        'assistente_social' => 'Assistente social',
        'coordenador' => 'Coord. pedagógica',
        'outro' => 'Outro',
    ];

    /**
     * @return list<array{id:int,user_id:int,nome:string,login:?string,papel:string,papel_rotulo:string,escola_id:?int,ativo:bool}>
     */
    public static function listar(): array
    {
        $out = [];
        foreach (PocRegistro::listar(self::TIPO, 200) as $r) {
            $p = $r['payload'];
            $papel = (string) ($p['papel'] ?? 'outro');
            $out[] = [
                'id' => (int) $r['id'],
                'user_id' => (int) ($p['user_id'] ?? 0),
                'nome' => (string) ($p['nome'] ?? $r['titulo']),
                'login' => isset($p['login']) ? (string) $p['login'] : null,
                'papel' => $papel,
                'papel_rotulo' => self::PAPEIS[$papel] ?? $papel,
                'escola_id' => isset($p['escola_id']) ? (int) $p['escola_id'] : null,
                'ativo' => (bool) ($p['ativo'] ?? true),
            ];
        }

        return $out;
    }

    public static function adicionar(int $userId, string $papel, ?int $escolaId = null): int
    {
        $user = User::query()->find($userId);
        if ($user === null) {
            throw new \RuntimeException('Usuário não encontrado.');
        }
        if (! isset(self::PAPEIS[$papel])) {
            $papel = 'outro';
        }

        foreach (self::listar() as $m) {
            if ($m['user_id'] === $userId && $m['ativo']) {
                throw new \RuntimeException('Usuário já está na equipe de atendimento.');
            }
        }

        $nome = (string) ($user->name ?? $user->login ?? 'Usuário #'.$userId);

        return PocRegistro::gravar(self::TIPO, $nome, self::PAPEIS[$papel] ?? $papel, [
            'user_id' => $userId,
            'nome' => $nome,
            'login' => $user->login ?? null,
            'papel' => $papel,
            'escola_id' => $escolaId,
            'ativo' => true,
            'incluido_em' => now()->toDateTimeString(),
            'incluido_por' => Auth::id(),
        ]);
    }

    public static function remover(int $registroId): void
    {
        $reg = PocRegistro::buscar($registroId);
        if ($reg === null || $reg['tipo'] !== self::TIPO) {
            throw new \RuntimeException('Membro da equipe não encontrado.');
        }
        $p = $reg['payload'];
        $p['ativo'] = false;
        $p['removido_em'] = now()->toDateTimeString();
        PocRegistro::atualizar($registroId, $p, null, 'Inativo');
    }

    /**
     * Admin/institucional sempre pode; demais precisam estar na equipe ativa.
     * Se a equipe ainda estiver vazia, libera (bootstrap).
     */
    public static function podeRegistrar(?User $user = null): bool
    {
        $user ??= Auth::user();
        if ($user === null) {
            return false;
        }

        try {
            if (method_exists($user, 'isAdmin') && $user->isAdmin()) {
                return true;
            }
            if (method_exists($user, 'isInstitutional') && $user->isInstitutional()) {
                return true;
            }
        } catch (\Throwable) {
            //
        }

        $ativos = array_values(array_filter(self::listar(), static fn (array $m): bool => $m['ativo']));
        if ($ativos === []) {
            return true; // bootstrap: ninguém cadastrado ainda
        }

        $uid = (int) $user->getKey();
        foreach ($ativos as $m) {
            if ($m['user_id'] === $uid) {
                return true;
            }
        }

        return false;
    }

    public static function membroAtual(?User $user = null): ?array
    {
        $user ??= Auth::user();
        if ($user === null) {
            return null;
        }
        $uid = (int) $user->getKey();
        foreach (self::listar() as $m) {
            if ($m['ativo'] && $m['user_id'] === $uid) {
                return $m;
            }
        }

        return null;
    }
}
