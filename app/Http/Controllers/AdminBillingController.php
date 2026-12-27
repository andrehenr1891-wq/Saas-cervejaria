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
            'valor' => ['required', 'numeric', 'min:0'],
            'intervalo_dias' => ['required', 'integer', 'min:1'],
            'descricao' => ['nullable', 'string'],
            'visivel' => ['nullable', 'boolean'],
        ]);

        $plano = Plano::create(array_merge([
            'maximo_clientes' => -1,
            'maximo_produtos' => -1,
            'maximo_fornecedores' => -1,
            'maximo_nfes' => -1,
            'maximo_nfces' => -1,
            'maximo_cte' => 0,
            'maximo_mdfe' => 0,
            'maximo_evento' => -1,
            'maximo_usuario' => -1,
            'delivery' => false,
            'perfil_id' => 1,
            'descricao' => $dados['descricao'] ?? $dados['nome'],
            'img' => '',
            'visivel' => (bool) ($dados['visivel'] ?? true),
            'maximo_usuario_simultaneo' => -1,
            'armazenamento' => 5000,
            'api_sieg' => false,
        ], $dados));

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
        ]);

        $plano->update([
            'nome' => $dados['nome'],
            'valor' => $dados['valor'],
            'intervalo_dias' => $dados['intervalo_dias'],
            'descricao' => $dados['descricao'] ?? $plano->descricao,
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
