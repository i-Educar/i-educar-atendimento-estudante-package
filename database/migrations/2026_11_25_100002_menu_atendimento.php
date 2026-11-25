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
        $escola = Menu::query()
            ->whereNull('parent_id')
            ->where(function ($q) {
                $q->where('process', 55)->orWhere('title', 'Escola');
            })
            ->first();

        if ($escola === null) {
            return;
        }

        $raiz = Menu::query()->updateOrCreate(['process' => Processos::RAIZ], [
            'parent_id' => $escola->getKey(),
            'title' => 'Atendimento ao estudante',
            'description' => 'Agenda e fila de atendimento — prioridade, presença e registro do cuidado',
            'link' => '/atendimento-estudante',
            'icon' => 'fa-handshake-o',
            'order' => 8,
            'type' => 2,
            'active' => true,
        ]);

        $operacaoIds = Menu::query()
            ->where('parent_id', $raiz->getKey())
            ->where('title', 'Operação')
            ->whereNull('process')
            ->pluck('id');

        $links = [
            [Processos::PAINEL, 'Painel', '/atendimento-estudante', 'Visão geral', 1],
            [Processos::FILA, 'Fila', '/atendimento-estudante/fila', 'Fila de espera', 2],
            [Processos::AGENDA, 'Agenda', '/atendimento-estudante/agenda', 'Agendamentos', 3],
            [Processos::REGISTRO, 'Registros', '/atendimento-estudante/registro', 'Histórico', 4],
        ];

        foreach ($links as [$processo, $titulo, $link, $descricao, $ordem]) {
            Menu::query()->updateOrCreate(['process' => $processo], [
                'parent_id' => $raiz->getKey(),
                'title' => $titulo,
                'description' => $descricao,
                'link' => $link,
                'order' => $ordem,
                'type' => 3,
                'active' => true,
            ]);
        }

        if ($operacaoIds->isNotEmpty()) {
            Menu::query()->whereIn('id', $operacaoIds)->delete();
        }

        // Remove grupos vazios legados (Cadastros/Relatórios/Auditoria sem folhas próprias)
        foreach (['Operação', 'Cadastros', 'Relatórios', 'Auditoria'] as $grupo) {
            $g = Menu::query()
                ->where('parent_id', $raiz->getKey())
                ->where('title', $grupo)
                ->whereNull('process')
                ->first();
            if ($g === null) {
                continue;
            }
            $folhas = Menu::query()->where('parent_id', $g->getKey())->count();
            if ($folhas === 0) {
                $g->delete();
            }
        }

        $processos = [Processos::RAIZ, Processos::PAINEL, Processos::FILA, Processos::AGENDA, Processos::REGISTRO];
        $tipos = DB::table('pmieducar.tipo_usuario')->where('ativo', 1)->get(['cod_tipo_usuario']);
        foreach ($tipos as $tipo) {
            foreach ($processos as $processo) {
                $menuId = Menu::query()->where('process', $processo)->value('id');
                if ($menuId === null) {
                    continue;
                }
                DB::table('pmieducar.menu_tipo_usuario')->updateOrInsert(
                    ['ref_cod_tipo_usuario' => $tipo->cod_tipo_usuario, 'menu_id' => $menuId],
                    ['cadastra' => 1, 'visualiza' => 1, 'exclui' => 0],
                );
            }
        }

        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }

    public function down(): void
    {
        $raiz = Menu::query()->where('process', Processos::RAIZ)->first();
        if ($raiz === null) {
            return;
        }
        $folhas = Menu::query()->where('parent_id', $raiz->getKey())->pluck('id');
        $ids = $folhas->push($raiz->getKey());
        DB::table('pmieducar.menu_tipo_usuario')->whereIn('menu_id', $ids)->delete();
        Menu::query()->whereIn('id', $folhas)->delete();
        $raiz->delete();
        if (class_exists(MenuCacheService::class)) {
            app(MenuCacheService::class)->flushAll();
        }
    }
};
