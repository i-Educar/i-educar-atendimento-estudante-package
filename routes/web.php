<?php

use iEducar\Packages\BuritiAtendimentoEstudante\Http\Controllers\AtendimentoController;
use Illuminate\Support\Facades\Route;

Route::prefix('atendimento-estudante')->group(function (): void {
    Route::get('/', [AtendimentoController::class, 'index']);
    Route::get('/fila', [AtendimentoController::class, 'fila']);
    Route::post('/fila', [AtendimentoController::class, 'salvarFila']);
    Route::post('/fila/{id}/atender', [AtendimentoController::class, 'atenderFila'])->whereNumber('id');
    Route::post('/fila/{id}/agendar', [AtendimentoController::class, 'agendarFila'])->whereNumber('id');
    Route::get('/agenda', [AtendimentoController::class, 'agenda']);
    Route::post('/agenda', [AtendimentoController::class, 'salvarAgenda']);
    Route::post('/agenda/{id}/atender', [AtendimentoController::class, 'atenderAgenda'])->whereNumber('id');
    Route::get('/registro', [AtendimentoController::class, 'registro']);
    Route::post('/registro', [AtendimentoController::class, 'salvarRegistro']);
    Route::get('/registro/{id}', [AtendimentoController::class, 'detalheRegistro'])->whereNumber('id');
    Route::post('/registro/{id}/finalizar', [AtendimentoController::class, 'finalizarRegistro'])->whereNumber('id');
    Route::post('/registro/{id}/anexo', [AtendimentoController::class, 'anexarRegistro'])->whereNumber('id');
    Route::get('/registro/{id}/anexo/{idx}', [AtendimentoController::class, 'baixarAnexo'])->whereNumber('id')->whereNumber('idx');
    Route::post('/registro/{id}/devolutiva', [AtendimentoController::class, 'salvarDevolutiva'])->whereNumber('id');
    Route::get('/historico', [AtendimentoController::class, 'historico']);
    Route::post('/historico/exportar', [AtendimentoController::class, 'exportarHistorico']);
    Route::get('/equipe', [AtendimentoController::class, 'equipe']);
    Route::post('/equipe', [AtendimentoController::class, 'salvarEquipe']);
    Route::post('/equipe/{id}/remover', [AtendimentoController::class, 'removerEquipe'])->whereNumber('id');
    Route::get('/config', [AtendimentoController::class, 'config']);
});
