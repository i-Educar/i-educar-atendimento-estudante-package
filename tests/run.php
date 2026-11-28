#!/usr/bin/env php
<?php
declare(strict_types=1);

require __DIR__.'/../src/Services/Agendamento.php';
require __DIR__.'/../src/Services/FilaAtendimento.php';

$ok=0; $fail=0;
$assert = static function(bool $c, string $m) use (&$ok,&$fail): void {
  echo ($c? '  OK  ':' FAIL ').$m."\n";
  $c ? $ok++ : $fail++;
};

$assert(\iEducar\Packages\BuritiAtendimentoEstudante\Services\Agendamento::encaixe('09:00','10:00',[['inicio'=>'10:00','fim'=>'11:00']])===true, 'encaixe livre');
$assert(\iEducar\Packages\BuritiAtendimentoEstudante\Services\Agendamento::encaixe('09:00','10:30',[['inicio'=>'10:00','fim'=>'11:00']])===false, 'encaixe conflito');
$Fila = \iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento::class;
$f = $Fila::ordenar([['id'=>1,'prioridade'=>1,'criado_em'=>'2026-01-02'],['id'=>2,'prioridade'=>5,'criado_em'=>'2026-01-03']]);
$assert($f[0]['id']===2, 'fila prioriza');
$base = [
    ['id'=>1,'aluno'=>'Ana','motivo'=>'Orientação','prioridade'=>2,'criado_em'=>'2026-01-02','origem'=>'fila'],
    ['id'=>2,'aluno'=>'Bruno','motivo'=>'Busca ativa','prioridade'=>5,'criado_em'=>'2026-01-03','origem'=>'busca_ativa'],
    ['id'=>3,'aluno'=>'Carla','motivo'=>'Mediação','prioridade'=>4,'criado_em'=>'2026-01-01','origem'=>'fila'],
];
$filtrada = $Fila::filtrar($base, ['q'=>'media']);
$assert(count($filtrada)===1 && $filtrada[0]['id']===3, 'filtro por texto');
$p4 = $Fila::filtrar($base, ['min_prioridade'=>4]);
$assert(count($p4)===2 && $p4[0]['id']===2, 'filtro mínimo mantém severos no topo');
$assert($Fila::maisSeveros($base)[0]['id']===2, 'mais severos');
$assert($Fila::rotuloPrioridade(5)==='Crítica', 'rótulo crítica');

echo "\nResultado: $ok ok, $fail falhas\n";
exit($fail>0?1:0);
