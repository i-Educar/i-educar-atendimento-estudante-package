<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Support;

use App\User;
use Illuminate\Support\Facades\Auth;

/**
 * Escopo de escola para usuários de nível Escola.
 */
final class EscopoEscola
{
    /** @return list<int>|null null = sem restrição (SME/admin) */
    public static function escolasDoUsuario(?User $user = null): ?array
    {
        $user ??= Auth::user();
        if ($user === null) {
            return [];
        }

        if (! method_exists($user, 'isSchooling') || ! $user->isSchooling()) {
            return null;
        }

        $ids = $user->schools()
            ->pluck('cod_escola')
            ->map(static fn ($id): int => (int) $id)
            ->filter(static fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        return $ids;
    }

    public static function restringeEscola(?User $user = null): bool
    {
        return self::escolasDoUsuario($user) !== null;
    }
}
