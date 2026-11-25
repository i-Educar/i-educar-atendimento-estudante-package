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

        Menu::query()->updateOrCreate(['process' => Processos::EQUIPE], [
            'parent_id' => $raiz->getKey(),
            'title' => 'Equipe autorizada',
            'description' => 'Profissionais que podem registrar atendimentos',
            'link' => '/atendimento-estudante/equipe',
            'order' => 5,
            'type' => 3,
            'active' => true,
        ]);

        $menuId = Menu::query()->where('process', Processos::EQUIPE)->value('id');
        if ($menuId === null) {
            return;
        }

        foreach (DB::table('pmieducar.tipo_usuario')->where('ativo', 1)->get(['cod_tipo_usuario']) as $tipo) {
            DB::table('pmieducar.menu_tipo_usuario')->updateOrInsert(
                ['ref_cod_tipo_usuario' => $tipo->cod_tipo_usuario, 'menu_id' => $menuId],
                ['cadastra' => 1, 'visualiza' => 1, 'exclui' => 0],
            );
        }

        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }

    public function down(): void
    {
        $menu = Menu::query()->where('process', Processos::EQUIPE)->first();
        if ($menu === null) {
            return;
        }
        DB::table('pmieducar.menu_tipo_usuario')->where('menu_id', $menu->getKey())->delete();
        $menu->delete();
    }
};
