<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Providers;

use iEducar\Packages\BuritiAtendimentoEstudante\Services\Agendamento;
use iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento;
use Illuminate\Support\ServiceProvider;

class AtendimentoEstudanteServiceProvider extends ServiceProvider
{
    public const string PACKAGE = 'buriti/i-educar-atendimento-estudante-package';

    public function register(): void
    {
        $this->app->singleton(Agendamento::class);
        $this->app->singleton(FilaAtendimento::class);
    }

    public function boot(): void
    {
    }
}
