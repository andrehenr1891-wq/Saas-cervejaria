<?php

namespace App\Http\Controllers;

use App\Models\Dominio;
use App\Services\AuditService;
use App\Services\DnsVerificationService;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class DominioController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Dominio::orderByDesc('principal')->get());
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'host' => ['required', 'string', 'max:190', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i', 'unique:dominios,host'],
            'redirecionar_www' => ['nullable', 'boolean'],
        ]);

        $empresaId = app(TenantContext::class)->empresaId();
        $dominio = Dominio::create([
            'empresa_id' => $empresaId,
            'host' => strtolower($dados['host']),
            'tipo' => 'proprio',
            'token_verificacao' => 'saas-verify-' . Str::random(24),
            'situacao' => 'pendente',
            'principal' => false,
            'redirecionar_www' => $dados['redirecionar_www'] ?? true,
        ]);

        AuditService::registrar('dominio_cadastrado', get_id_user(), $empresaId, 'dominios', $dominio->id, ['host' => $dominio->host]);

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', 'Domínio cadastrado! Configure o TXT: _saas-verificacao.' . preg_replace('/^www\./i', '', $dominio->host) . ' = ' . $dominio->token_verificacao);
        }

        return response()->json([
            'dominio' => $dominio,
            'instrucao_dns' => [
                'tipo' => 'TXT',
                'nome' => '_saas-verificacao.' . preg_replace('/^www\./i', '', $dominio->host),
                'valor' => $dominio->token_verificacao,
            ],
        ], 201);
    }

    public function verificar(Request $request, int $id, DnsVerificationService $dns)
    {
        $dominio = Dominio::findOrFail($id);
        $ok = $dns->verificar($dominio);

        if (!$request->wantsJson()) {
            return back()->with('flash_sucesso', $ok ? 'Domínio verificado com sucesso!' : 'Registro TXT ainda não propagado.');
        }

        return response()->json([
            'verificado' => $ok,
            'situacao' => $dominio->situacao,
        ], $ok ? 200 : 422);
    }

    public function destroy(int $id)
    {
        $dominio = Dominio::findOrFail($id);
        $dominio->delete();
        return back()->with('flash_sucesso', 'Domínio removido.');
    }
}
