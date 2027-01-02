<?php

namespace App\Console\Commands;

use App\Services\WhatsappAutomacaoService;
use Illuminate\Console\Command;

class WhatsappAutomacaoCommand extends Command
{
    protected $signature = 'saas:whatsapp-automacao';
    protected $description = 'Executa a régua automática D-3 de WhatsApp (Plano Básico e Renovações Não Recorrentes)';

    public function handle(WhatsappAutomacaoService $service): int
    {
        $res = $service->executarReguaD3();
        $this->info("Disparos realizados — Básico D-3: {$res['basico_enviados']} | Renovação D-3: {$res['renovacao_enviados']}");
        return self::SUCCESS;
    }
}
