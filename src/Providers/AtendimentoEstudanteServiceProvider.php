<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Providers;

use Illuminate\Support\ServiceProvider;

class AtendimentoEstudanteServiceProvider extends ServiceProvider
{
    public const string PACKAGE = 'buriti/i-educar-atendimento-estudante-package';

    public function register(): void
    {
        // Services são value objects — instanciar com `new` nos callers (não bind no container).
    }

    public function boot(): void
    {
    }
}
