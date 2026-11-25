<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Providers;

use iEducar\Packages\BuritiAtendimentoEstudante\Console\AtendimentoDemoCommand;
use iEducar\Packages\BuritiAtendimentoEstudante\Support\Identidade;
use iEducar\Packages\BuritiAtendimentoEstudante\Support\MenuFluxo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AtendimentoEstudanteServiceProvider extends ServiceProvider
{
    public const string PACKAGE = 'buriti/i-educar-atendimento-estudante-package';

    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__, 2).'/config/atendimento.php', 'atendimento');
    }

    public function boot(): void
    {
        if (class_exists(\iEducar\Packages\BuritiLagunaAmbiente\Support\BuritiUi::class)) {
            \iEducar\Packages\BuritiLagunaAmbiente\Support\BuritiUi::registrar();
        }
        $root = dirname(__DIR__, 2);
        $this->loadViewsFrom($root.'/resources/views', 'atendimento');

        if ($this->app->runningInConsole()) {
            if (\App\Support\Tenancy\PackageTenant::allows(self::PACKAGE)) {
                $this->loadMigrationsFrom($root.'/database/migrations');
            }
            $this->commands([AtendimentoDemoCommand::class]);
        }

        Route::middleware([
            'web',
            'ieducar.navigation',
            'ieducar.footer',
            'ieducar.xssbypass',
            'ieducar.suspended',
            'auth',
            'ieducar.checkresetpassword',
        ])->group($root.'/routes/web.php');

        View::composer('atendimento::*', function ($view): void {
            $view->with('identidade', Identidade::tokens());
            $view->with('menuGrupos', MenuFluxo::grupos([
                'painel' => true,
                'fila' => true,
                'agenda' => true,
                'registro' => true,
                'historico' => true,
                'equipe' => true,
                'config' => true,
            ]));
        });
    }
}
