<?php

namespace App\Http\Controllers;

use App\Services\CervejariaOnboardingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CervejariaOnboardingController extends Controller
{
    public function __construct(private readonly CervejariaOnboardingService $onboarding)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $dados = $request->validate([
            'razao_social' => ['required', 'string', 'max:150'],
            'nome_fantasia' => ['nullable', 'string', 'max:150'],
            'cpf_cnpj' => ['required', 'string', 'max:20'],
            'email' => ['required', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:30'],
            'cidade_id' => ['required', 'integer'],
            'dono_nome' => ['required', 'string', 'max:120'],
            'dono_login' => ['required', 'string', 'max:60', 'unique:usuarios,login'],
            'dono_email' => ['nullable', 'email', 'max:120'],
            'dono_senha' => ['required', 'string', 'min:8'],
            'plano_id' => ['nullable', 'integer'],
            'plano_slug' => ['nullable', 'in:vitrine,eventos,completo'],
            'slug' => ['nullable', 'string', 'max:80'],
        ]);

        $resultado = $this->onboarding->registrar($dados);

        return response()->json([
            'empresa_id' => $resultado['empresa']->id,
            'usuario_id' => $resultado['usuarioDono']->id,
            'site_slug' => $resultado['siteConfig']->slug,
            'perfis' => array_keys($resultado['perfis']),
        ], 201);
    }
}
