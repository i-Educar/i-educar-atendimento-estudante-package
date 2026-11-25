<?php

return [
    'public' => [
        'aparecer_na_home' => false,
        'titulo' => 'Atendimento ao estudante',
        'ordem' => 62,
        'url' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | PoC operacional — atendimento ao estudante
    |--------------------------------------------------------------------------
    |
    | usar_alunos_nucleo      Quando true, o select do formulário "fila"
    |                         puxa alunos reais de pmieducar.aluno via
    |                         cadastro.pessoa.
    | seed_demo_se_vazio      Se o poc_registro estiver vazio, popula a UI
    |                         com uma fila demo.
    |
    */
    'usar_alunos_nucleo' => (bool) env('ATENDIMENTO_USAR_ALUNOS_NUCLEO', true),
    'seed_demo_se_vazio' => (bool) env('ATENDIMENTO_SEED_DEMO', true),

    /*
    |--------------------------------------------------------------------------
    | Regras de fluxo educacional
    |--------------------------------------------------------------------------
    */
    'limite_ausencias_alerta' => (int) env('ATENDIMENTO_LIMITE_AUSENCIAS', 3),
    'max_atendimentos_continuos' => (int) env('ATENDIMENTO_MAX_CONTINUOS', 12),
    'anexo_max_kb' => (int) env('ATENDIMENTO_ANEXO_MAX_KB', 5120),
];
