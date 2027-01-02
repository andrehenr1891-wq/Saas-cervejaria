<?php

namespace App\Http\Controllers;

use App\Models\SaasConfig;
use App\Models\SaasWhatsappAutomacao;
use App\Models\SaasWhatsappDisparo;
use App\Services\AuditService;
use App\Services\SaasChatService;
use App\Services\WhatsappAutomacaoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsappAutomacaoController extends Controller
{
    private function assertSuper(): void
    {
        $usr = session('user_logged');
        if (!$usr || empty($usr['super'])) {
            abort(403, 'Acesso restrito ao Super Admin.');
        }
    }

    public function salvarApi(Request $request, WhatsappAutomacaoService $service)
    {
        $this->assertSuper();
        $dados = $request->validate([
            'provedor' => ['required', 'in:dry_run,meta_cloud,evolution_api,zapi'],
            'url' => ['nullable', 'url', 'max:255'],
            'instancia' => ['nullable', 'string', 'max:120'],
            'token' => ['nullable', 'string', 'max:500'],
            'webhook_token' => ['nullable', 'string', 'max:120'],
        ]);

        $service->salvarConfiguracaoApi($dados);
        AuditService::registrar('admin_whatsapp_api_config', get_id_user(), null, 'saas_configuracoes');

        return back()->with('flash_sucesso', 'Configuração da API de WhatsApp salva com segurança!');
    }

    public function salvarTemplate(Request $request, int $id)
    {
        $this->assertSuper();
        $tpl = SaasWhatsappAutomacao::findOrFail($id);
        $dados = $request->validate([
            'mensagem_template' => ['required', 'string', 'max:2000'],
            'dias_antes' => ['required', 'integer', 'min:0', 'max:30'],
            'ativo' => ['nullable'],
        ]);

        $tpl->mensagem_template = $dados['mensagem_template'];
        $tpl->dias_antes = (int) $dados['dias_antes'];
        $tpl->ativo = $request->boolean('ativo');
        $tpl->save();

        AuditService::registrar('admin_whatsapp_template_salvo', get_id_user(), null, 'saas_whatsapp_automacoes', $tpl->id);

        return back()->with('flash_sucesso', "Template '{$tpl->titulo}' atualizado!");
    }

    public function testarDisparo(Request $request, WhatsappAutomacaoService $service)
    {
        $this->assertSuper();
        $dados = $request->validate([
            'telefone_teste' => ['required', 'string', 'max:30'],
            'evento' => ['required', 'string', 'max:60'],
        ]);

        $disparo = $service->disparar($dados['evento'], $dados['telefone_teste'], [
            'nome' => 'Teste SuperAdmin',
            'cervejaria' => 'Cervejaria Exemplo',
            'plano' => 'Completo',
            'login' => 'exemplo.bier',
            'senha_temporaria' => 'Temp@Teste123',
            'data_vencimento' => now()->addDays(3)->toDateString(),
        ]);

        return back()->with('flash_sucesso', 'Disparo de teste processado com status: ' . ($disparo?->status ?? 'ignorado (template inativo)'));
    }

    public function executarRegua(WhatsappAutomacaoService $service)
    {
        $this->assertSuper();
        $res = $service->executarReguaD3();
        AuditService::registrar('admin_whatsapp_regua_executada', get_id_user(), null, 'saas_whatsapp_disparos', null, $res);

        return back()->with('flash_sucesso', "Régua D-3 executada: {$res['basico_enviados']} aviso(s) Plano Básico e {$res['renovacao_enviados']} lembrete(s) de renovação.");
    }

    public function reenviarDisparo(int $id, WhatsappAutomacaoService $service)
    {
        $this->assertSuper();
        $disparo = SaasWhatsappDisparo::findOrFail($id);
        $service->reenviar($disparo);

        return back()->with('flash_sucesso', "Reenvio processado (status: {$disparo->status}).");
    }

    public function webhookLead(Request $request, string $token, WhatsappAutomacaoService $service, SaasChatService $chat): JsonResponse
    {
        $esperado = (string) SaasConfig::obter('wa_webhook_token', '');
        if ($esperado === '' || !hash_equals($esperado, $token)) {
            return response()->json(['erro' => 'Token de webhook inválido.'], 401);
        }

        $res = $service->processarWebhookLead($request->all(), $chat);
        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function cronRegua(Request $request, WhatsappAutomacaoService $service): JsonResponse
    {
        $secret = (string) env('CRON_SECRET', '');
        $fornecido = (string) ($request->header('X-Cron-Secret') ?: $request->bearerToken() ?: '');
        if ($secret === '' || !hash_equals($secret, $fornecido)) {
            return response()->json(['erro' => 'Não autorizado.'], 401);
        }

        return response()->json($service->executarReguaD3());
    }
}
