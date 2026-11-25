<?php

namespace iEducar\Packages\BuritiAtendimentoEstudante\Console;

use iEducar\Packages\BuritiAtendimentoEstudante\Services\AtendimentoDemoService;
use Illuminate\Console\Command;

class AtendimentoDemoCommand extends Command
{
    protected $signature = 'atendimento:demo {--force : Recria fila/registros demo}';

    protected $description = 'PoC — povoa fila de atendimento em várias situações com atores distintos';

    public function handle(AtendimentoDemoService $demo): int
    {
        $this->info('Atendimento ao estudante · carga demo');
        $r = $demo->executar((bool) $this->option('force'));
        if ($r['pulado']) {
            $this->warn('  '.$r['mensagem']);

            return self::SUCCESS;
        }
        if (str_contains($r['mensagem'], 'ausente')) {
            $this->error('  '.$r['mensagem']);

            return self::FAILURE;
        }
        $this->line('  '.$r['mensagem']);

        return self::SUCCESS;
    }
}
