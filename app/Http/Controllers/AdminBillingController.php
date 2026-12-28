<?php

namespace App\Http\Controllers;

use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use App\Services\AssinaturaService;
use App\Services\AuditService;
use App\Services\Billing\PaymentGatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminBillingController extends Controller
{
    private function assertSuperAdmin(): void
    {
        $usr = session('user_logged');
        if (!$usr || empty($usr['super'])) {
            abort(403, 'Acesso restrito ao Super Admin.');
        }
    }

    public function salvarGateway(Request $request)
    {
        $this->assertSuperAdmin();

        $dados = $request->validate([
            'provedor' => ['required', 'in:' . implode(',', PaymentGatewayManager::PROVEDORES)],
            'ambiente' => ['required', 'in:sandbox,producao'],
            'ativo' => ['required', 'boolean'],
            'credenciais' => ['required', 'array'],
        ]);

        $config = GatewayConfig::firstOrNew(['provedor' => $dados['provedor']]);
        $config->ambiente = $dados['ambiente'];
        $config->ativo = $dados['ativo'];
        $config->setCredenciais($dados['credenciais']);
        $config->save();

        AuditService::registrar('gateway_configurado', get_id_user(), null, 'gateway_configs', $config->id, ['provedor' => $config->provedor]);

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', 'Gateway configurado com sucesso.');
        }

        return response()->json(['provedor' => $config->provedor, 'ambiente' => $config->ambiente, 'ativo' => $config->ativo]);
    }

    public function salvarPlano(Request $request)
    {
        $this->assertSuperAdmin();

        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:100'],
            'valor' => ['required', 'numeric', 'min:0'],
            'intervalo_dias' => ['required', 'integer', 'min:1'],
            'descricao' => ['nullable', 'string'],
            'visivel' => ['nullable', 'boolean'],
            'modo_liberacao' => ['nullable', 'in:automatico_pagamento,aprovacao_admin'],
            'modulos' => ['nullable', 'array'],
            'max_usuarios' => ['nullable', 'integer', 'min:-1'],
            'desconto_3m' => ['nullable', 'numeric', 'min:0', 'max:95'],
            'desconto_6m' => ['nullable', 'numeric', 'min:0', 'max:95'],
            'desconto_12m' => ['nullable', 'numeric', 'min:0', 'max:95'],
            'permite_recorrencia' => ['nullable', 'boolean'],
        ]);

        $modulosMap = [];
        foreach (array_keys(Plano::MODULOS_DISPONIVEIS) as $chave) {
            $modulosMap[$chave] = !empty($dados['modulos'][$chave]);
        }
        $slug = \Illuminate\Support\Str::slug($dados['slug'] ?? $dados['nome']);
        if ($slug !== '' && Plano::where('slug', $slug)->exists()) {
            $slug .= '-' . \Illuminate\Support\Str::random(4);
        }
        $ehGratuito = (float) $dados['valor'] <= 0;

        $plano = Plano::create([
            'nome' => $dados['nome'],
            'slug' => $slug ?: null,
            'valor' => $dados['valor'],
            'intervalo_dias' => $dados['intervalo_dias'],
            'maximo_clientes' => -1,
            'maximo_produtos' => -1,
            'maximo_fornecedores' => -1,
            'maximo_nfes' => -1,
            'maximo_nfces' => -1,
            'maximo_cte' => 0,
            'maximo_mdfe' => 0,
            'maximo_evento' => -1,
            'maximo_usuario' => (int) ($dados['max_usuarios'] ?? -1),
            'delivery' => false,
            'perfil_id' => 1,
            'descricao' => $dados['descricao'] ?? $dados['nome'],
            'img' => '',
            'visivel' => (bool) ($dados['visivel'] ?? true),
            'modo_liberacao' => $ehGratuito ? 'aprovacao_admin' : ($dados['modo_liberacao'] ?? 'automatico_pagamento'),
            'config' => [
                'modulos' => $modulosMap,
                'max_usuarios' => (int) ($dados['max_usuarios'] ?? -1),
                'permite_recorrencia' => !$ehGratuito && (bool) ($dados['permite_recorrencia'] ?? true),
                'permite_renovacao' => !$ehGratuito,
                'descontos_ciclos' => [
                    'trimestral_3m' => $ehGratuito ? 0 : (float) ($dados['desconto_3m'] ?? 0),
                    'semestral_6m' => $ehGratuito ? 0 : (float) ($dados['desconto_6m'] ?? 0),
                    'anual_12m' => $ehGratuito ? 0 : (float) ($dados['desconto_12m'] ?? 0),
                ],
            ],
            'maximo_usuario_simultaneo' => -1,
            'armazenamento' => 5000,
            'api_sieg' => false,
        ]);

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', 'Plano criado com sucesso.');
        }

        return response()->json($plano, 201);
    }

    public function editarPlano(Request $request, int $id)
    {
        $this->assertSuperAdmin();

        $plano = Plano::findOrFail($id);
        $dados = $request->validate([
            'nome' => ['required', 'string', 'max:100'],
            'valor' => ['required', 'numeric', 'min:0'],
            'intervalo_dias' => ['required', 'integer', 'min:1'],
            'descricao' => ['nullable', 'string'],
            'modo_liberacao' => ['nullable', 'in:automatico_pagamento,aprovacao_admin'],
            'modulos' => ['nullable', 'array'],
            'max_usuarios' => ['nullable', 'integer', 'min:-1'],
            'desconto_3m' => ['nullable', 'numeric', 'min:0', 'max:95'],
            'desconto_6m' => ['nullable', 'numeric', 'min:0', 'max:95'],
            'desconto_12m' => ['nullable', 'numeric', 'min:0', 'max:95'],
            'permite_recorrencia' => ['nullable', 'boolean'],
        ]);

        $configAtual = $plano->config ?? [];
        if ($request->has('modulos_presentes')) {
            $modulosMap = [];
            foreach (array_keys(Plano::MODULOS_DISPONIVEIS) as $chave) {
                $modulosMap[$chave] = !empty($dados['modulos'][$chave]);
            }
            $configAtual['modulos'] = $modulosMap;
        }
        if (isset($dados['max_usuarios'])) {
            $configAtual['max_usuarios'] = (int) $dados['max_usuarios'];
        }
        $ehGratuito = (float) $dados['valor'] <= 0;
        $configAtual['permite_renovacao'] = !$ehGratuito;
        if ($request->has('desconto_3m') || $request->has('desconto_6m') || $request->has('desconto_12m')) {
            $configAtual['descontos_ciclos'] = [
                'trimestral_3m' => $ehGratuito ? 0 : (float) ($dados['desconto_3m'] ?? ($configAtual['descontos_ciclos']['trimestral_3m'] ?? 0)),
                'semestral_6m' => $ehGratuito ? 0 : (float) ($dados['desconto_6m'] ?? ($configAtual['descontos_ciclos']['semestral_6m'] ?? 0)),
                'anual_12m' => $ehGratuito ? 0 : (float) ($dados['desconto_12m'] ?? ($configAtual['descontos_ciclos']['anual_12m'] ?? 0)),
            ];
        }
        if ($request->has('permite_recorrencia')) {
            $configAtual['permite_recorrencia'] = !$ehGratuito && (bool) $dados['permite_recorrencia'];
        }

        $plano->update([
            'nome' => $dados['nome'],
            'valor' => $dados['valor'],
            'intervalo_dias' => $dados['intervalo_dias'],
            'descricao' => $dados['descricao'] ?? $plano->descricao,
            'modo_liberacao' => $ehGratuito ? 'aprovacao_admin' : ($dados['modo_liberacao'] ?? $plano->modo_liberacao),
            'config' => $configAtual,
        ]);

        AuditService::registrar('plano_atualizado', get_id_user(), null, 'planos', $plano->id);

        return back()->with('flash_sucesso', 'Plano atualizado com sucesso.');
    }

    public function togglePlano(int $id)
    {
        $this->assertSuperAdmin();

        $plano = Plano::findOrFail($id);
        $plano->visivel = !$plano->visivel;
        $plano->save();

        return back()->with('flash_sucesso', 'Visibilidade do plano atualizada.');
    }

    public function excluirPlano(int $id)
    {
        $this->assertSuperAdmin();

        $plano = Plano::findOrFail($id);
        if (\App\Models\Assinatura::where('plano_id', $plano->id)->where('status', 'ativa')->exists()) {
            return back()->withErrors(['plano' => 'Não é possível excluir um plano com assinaturas ativas.']);
        }
        $plano->delete();

        AuditService::registrar('plano_excluido', get_id_user(), null, 'planos', $id);

        return back()->with('flash_sucesso', 'Plano excluído.');
    }

    public function seedPlanosPadrao()
    {
        $this->assertSuperAdmin();

        (new \Database\Seeders\PlanosPadraoSeeder())->run();
        AuditService::registrar('planos_padrao_criados', get_id_user(), null, 'planos', null);

        return back()->with('flash_sucesso', '4 planos padrão verificados/criados com sucesso!');
    }

    public function excluirGateway(int $id)
    {
        $this->assertSuperAdmin();

        GatewayConfig::findOrFail($id)->delete();
        AuditService::registrar('gateway_excluido', get_id_user(), null, 'gateway_configs', $id);

        return back()->with('flash_sucesso', 'Gateway removido.');
    }

    public function contratarAssinatura(Request $request, AssinaturaService $service): JsonResponse
    {
        $this->assertSuperAdmin();

        $dados = $request->validate([
            'empresa_id' => ['required', 'integer'],
            'plano_id' => ['required', 'integer'],
            'provedor' => ['required', 'in:' . implode(',', PaymentGatewayManager::PROVEDORES)],
        ]);

        $empresa = Empresa::findOrFail($dados['empresa_id']);
        $plano = Plano::findOrFail($dados['plano_id']);

        return response()->json($service->contratar($empresa, $plano, $dados['provedor']), 201);
    }

    public function webhook(Request $request, string $provedor, AssinaturaService $service): JsonResponse
    {
        $service->processarWebhook($provedor, $request);
        return response()->json(['ok' => true]);
    }
}
