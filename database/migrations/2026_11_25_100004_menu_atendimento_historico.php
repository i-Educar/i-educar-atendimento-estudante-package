<?php

use App\Menu;
use App\Services\MenuCacheService;
use iEducar\Packages\BuritiAtendimentoEstudante\Support\Processos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $raiz = Menu::query()->where('process', Processos::RAIZ)->first();
        if ($raiz === null) {
            return;
        }

        Menu::query()->updateOrCreate(['process' => Processos::RAIZ], [
            'description' => 'Agenda → registrar o feito → finalizado · histórico por aluno ou atendente',
        ]);

        Menu::query()->updateOrCreate(['process' => Processos::REGISTRO], [
            'parent_id' => $raiz->getKey(),
            'title' => 'Registrar atendimento',
            'description' => 'O que foi feito, participantes e finalização',
            'link' => '/atendimento-estudante/registro',
            'order' => 4,
            'type' => 3,
            'active' => true,
        ]);

        Menu::query()->updateOrCreate(['process' => Processos::HISTORICO], [
            'parent_id' => $raiz->getKey(),
            'title' => 'Histórico',
            'description' => 'Busca por aluno ou pessoa que atendeu',
            'link' => '/atendimento-estudante/historico',
            'order' => 6,
            'type' => 3,
            'active' => true,
        ]);

        $menuId = Menu::query()->where('process', Processos::HISTORICO)->value('id');
        if ($menuId === null) {
            return;
        }

        foreach (DB::table('pmieducar.tipo_usuario')->where('ativo', 1)->get(['cod_tipo_usuario']) as $tipo) {
            DB::table('pmieducar.menu_tipo_usuario')->updateOrInsert(
                ['ref_cod_tipo_usuario' => $tipo->cod_tipo_usuario, 'menu_id' => $menuId],
                ['cadastra' => 0, 'visualiza' => 1, 'exclui' => 0],
            );
        }

        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }

    public function down(): void
    {
        $menu = Menu::query()->where('process', Processos::HISTORICO)->first();
        if ($menu === null) {
            return;
        }
        DB::table('pmieducar.menu_tipo_usuario')->where('menu_id', $menu->getKey())->delete();
        $menu->delete();
    }
};
