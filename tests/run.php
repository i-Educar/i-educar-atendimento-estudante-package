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
$f = \iEducar\Packages\BuritiAtendimentoEstudante\Services\FilaAtendimento::ordenar([['id'=>1,'prioridade'=>1,'criado_em'=>'2026-01-02'],['id'=>2,'prioridade'=>5,'criado_em'=>'2026-01-03']]);
$assert($f[0]['id']===2, 'fila prioriza');

echo "\nResultado: $ok ok, $fail falhas\n";
exit($fail>0?1:0);
