<?php

namespace App\Http\Controllers;

use App\Models\Assinatura;
use App\Models\Empresa;
use App\Models\GatewayConfig;
use App\Models\Plano;
use App\Models\SaasCupom;
use App\Models\SaasPedidoAdesao;
use App\Models\Usuario;
use App\Services\AuditService;
use App\Services\CervejariaOnboardingService;
use App\Services\GratuitoAntiAbuseService;
use App\Services\PasswordPolicyService;
use App\Services\PasswordService;
use App\Services\SaasChatService;
use App\Services\WhatsappAutomacaoService;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdesaoPlanoController extends Controller
{
    private function resolverPlano(string $slug): Plano
    {
        return Plano::where('visivel', true)
            ->where(function ($q) use ($slug) {
                $q->where('slug', $slug);
                if (is_numeric($slug)) {
                    $q->orWhere('id', (int) $slug);
                }
            })
            ->firstOrFail();
    }

    private function ehEnterpriseIot(?Plano $plano): bool
    {
        if (!$plano) {
            return false;
        }
        return ($plano->slug ?? '') === 'enterprise-iot'
            || str_contains(mb_strtolower((string) $plano->nome), 'enterprise');
    }

    public function form(string $slug)
    {
        $plano = $this->resolverPlano($slug);
        return view('adesao.contratar', compact('plano'));
    }

    public function enviar(Request $request, string $slug, GratuitoAntiAbuseService $antiAbuse, SaasChatService $chat)
    {
        $plano = $this->resolverPlano($slug);

        $ehEnterprise = $this->ehEnterpriseIot($plano);
        $rules = [
            'razao_social' => ['required', 'string', 'max:150'],
            'nome_fantasia' => ['nullable', 'string', 'max:150'],
            'cpf_cnpj' => ['required', 'string', 'max:25'],
            'email' => ['required', 'email', 'max:150'],
            'whatsapp' => ['required', 'string', 'max:30'],
            'cidade_uf' => ['nullable', 'string', 'max:120'],
            'cupom_codigo' => ['nullable', 'string', 'max:50'],
            'ciclo_meses' => ['nullable', 'integer', 'in:1,3,6,12'],
            'renovacao_automatica' => ['nullable', 'boolean'],
        ];
        if ($ehEnterprise) {
            $rules['ciencia_equipamentos_nao_inclusos'] = ['required', 'accepted'];
        }

        $dados = $request->validate($rules, [
            'ciencia_equipamentos_nao_inclusos.required' => 'Você deve confirmar ciência de que os equipamentos físicos não estão inclusos no plano Enterprise IoT.',
            'ciencia_equipamentos_nao_inclusos.accepted' => 'Você deve confirmar ciência de que os equipamentos físicos não estão inclusos no plano Enterprise IoT.',
        ]);

        if ($plano->ehGratuito()) {
            $check = $antiAbuse->verificarOuRegistrar($request, $dados, $plano->id);
            if ($check['bloqueado']) {
                return back()->withInput()->withErrors(['adesao' => $check['motivo']]);
            }
            $cicloMeses = 1;
            $descontoCiclo = 0.0;
            $valorFinal = 0.0;
            $renovacaoAutomatica = false;
        } else {
            $calc = $plano->calcularValorCiclo((int) ($dados['ciclo_meses'] ?? 1));
            $cicloMeses = $calc['ciclo_meses'];
            $descontoCiclo = $calc['desconto_percentual'];
            $valorFinal = $calc['valor_final'];
            $renovacaoAutomatica = $plano->permiteRecorrencia() && (bool) ($dados['renovacao_automatica'] ?? true);
        }

        $cupomId = null;
        if (!$plano->ehGratuito() && !empty($dados['cupom_codigo'])) {
            $cupom = SaasCupom::where('codigo', strtoupper(trim($dados['cupom_codigo'])))
                ->where('ativo', true)
                ->first();
            if ($cupom && ($cupom->limite_usos <= 0 || $cupom->usos_realizados < $cupom->limite_usos)) {
                $cupomId = $cupom->id;
                $valorFinal = $cupom->tipo === 'percentual'
                    ? max(0, round($valorFinal * (1 - ($cupom->valor / 100)), 2))
                    : max(0, round($valorFinal - $cupom->valor, 2));
                $cupom->increment('usos_realizados');
            }
        }

        $requerAprovacao = $plano->ehGratuito() || ($plano->modo_liberacao === 'aprovacao_admin');
        $gateway = GatewayConfig::where('ativo', true)->first();

        $cienciaPayload = null;
        if ($ehEnterprise) {
            $cienciaPayload = json_encode([
                'ciencia_equipamentos_nao_inclusos' => true,
                'versao_ciencia' => config('enterprise_iot.versao_ciencia'),
                'confirmado_em' => now()->toIso8601String(),
                'contratante' => $dados['razao_social'],
                'email' => $dados['email'],
                'ip' => $request->ip(),
            ], JSON_UNESCAPED_UNICODE);
        }

        $pedido = SaasPedidoAdesao::create([
            'plano_id' => $plano->id,
            'cupom_id' => $cupomId,
            'razao_social' => $dados['razao_social'],
            'nome_fantasia' => !empty($dados['nome_fantasia']) ? $dados['nome_fantasia'] : $dados['razao_social'],
            'cpf_cnpj' => $dados['cpf_cnpj'],
            'email' => $dados['email'],
            'whatsapp' => $dados['whatsapp'],
            'cidade_uf' => $dados['cidade_uf'] ?? null,
            'valor_final' => $valorFinal,
            'ciclo_meses' => $cicloMeses,
            'desconto_ciclo_percentual' => $descontoCiclo,
            'renovacao_automatica' => $renovacaoAutomatica,
            'status' => $requerAprovacao ? 'aguardando_aprovacao' : 'aguardando_pagamento',
            'token_ativacao' => Str::random(48),
            'gateway_provedor' => $requerAprovacao ? null : ($gateway?->provedor),
            'gateway_referencia' => $requerAprovacao ? null : ('adesao_' . Str::random(16)),
            'observacao_admin' => $cienciaPayload,
        ]);

        if ($ehEnterprise) {
            AuditService::registrar('enterprise_iot_ciencia_equipamentos', null, null, 'saas_pedidos_adesao', $pedido->id, [
                'plano_id' => $plano->id,
                'plano_slug' => $plano->slug,
                'versao_ciencia' => config('enterprise_iot.versao_ciencia'),
                'contratante' => $pedido->razao_social,
                'email' => $pedido->email,
                'confirmado_em' => now()->toIso8601String(),
            ]);
        }

        if ($plano->ehGratuito() || $requerAprovacao) {
            $msg = "Nova solicitação de acesso ao plano {$plano->nome}:\n"
                . "Razão Social: {$pedido->razao_social}\n"
                . "Nome Fantasia: {$pedido->nome_fantasia}\n"
                . "CPF/CNPJ: {$pedido->cpf_cnpj}\n"
                . "WhatsApp: {$pedido->whatsapp}\n"
                . "E-mail: {$pedido->email}\n"
                . (!empty($pedido->cidade_uf) ? "Cidade/UF: {$pedido->cidade_uf}" : '');

            $chat->registrarSolicitacao([
                'tipo' => $plano->ehGratuito() ? 'plano_gratuito' : 'plano_pago',
                'referencia_id' => $pedido->id,
                'nome_cervejaria' => $pedido->nome_fantasia ?: $pedido->razao_social,
                'nome_contato' => $pedido->razao_social,
                'email' => $pedido->email,
                'whatsapp' => $pedido->whatsapp,
                'cidade_uf' => $pedido->cidade_uf,
                'assunto' => 'Solicitação de Plano: ' . $plano->nome,
                'alerta_titulo' => ($plano->ehGratuito() ? 'Solicitação Plano Gratuito: ' : 'Solicitação de Plano: ') . ($pedido->nome_fantasia ?: $pedido->razao_social),
                'mensagem' => trim($msg),
            ]);
        }

        return redirect()->route('adesao.status', ['token' => $pedido->token_ativacao]);
    }

    public function status(string $token)
    {
        $pedido = SaasPedidoAdesao::with('plano')->where('token_ativacao', $token)->firstOrFail();
        return view('adesao.status', compact('pedido'));
    }

    public function formAtivar(string $token)
    {
        $pedido = SaasPedidoAdesao::with('plano')
            ->where('token_ativacao', $token)
            ->whereNull('ativado_em')
            ->firstOrFail();

        if ($pedido->status !== 'pagamento_confirmado') {
            return redirect()->route('adesao.status', ['token' => $token])
                ->withErrors(['adesao' => 'Este pedido ainda aguarda confirmação de pagamento ou aprovação.']);
        }

        return view('adesao.ativar', compact('pedido'));
    }

    public function ativar(Request $request, string $token, CervejariaOnboardingService $onboarding, WhatsappAutomacaoService $waService)
    {
        $pedido = SaasPedidoAdesao::with('plano')
            ->where('token_ativacao', $token)
            ->whereNull('ativado_em')
            ->firstOrFail();

        if ($pedido->status !== 'pagamento_confirmado') {
            return redirect()->route('adesao.status', ['token' => $token])
                ->withErrors(['adesao' => 'Pagamento ainda não confirmado para ativação.']);
        }

        $dados = $request->validate([
            'dono_nome' => ['nullable', 'string', 'max:120'],
            'login' => ['required', 'string', 'min:3', 'max:60', 'unique:usuarios,login'],
            'senha' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if ($erroSenha = PasswordPolicyService::validar($dados['senha'])) {
            return back()->withInput()->withErrors(['senha' => $erroSenha]);
        }

        if (!$pedido->empresa_id) {
            $res = $onboarding->registrar([
                'razao_social' => $pedido->razao_social,
                'nome_fantasia' => $pedido->nome_fantasia ?? $pedido->razao_social,
                'cpf_cnpj' => $pedido->cpf_cnpj,
                'email' => $pedido->email,
                'telefone' => $pedido->whatsapp,
                'cidade_id' => 1,
                'dono_nome' => !empty($dados['dono_nome']) ? $dados['dono_nome'] : ($pedido->nome_fantasia ?? $pedido->razao_social),
                'dono_login' => $dados['login'],
                'dono_email' => $pedido->email,
                'dono_senha' => $dados['senha'],
                'plano_id' => $pedido->plano_id,
                'plano_slug' => $pedido->plano?->slug ?? 'basico',
                'troca_senha_obrigatoria' => false,
                'expiracao' => now()->addMonths(max(1, (int) $pedido->ciclo_meses))->toDateString(),
            ]);

            $pedido->empresa_id = $res['empresa']->id;
            Assinatura::create([
                'empresa_id' => $res['empresa']->id,
                'plano_id' => $pedido->plano_id,
                'provedor' => $pedido->gateway_provedor ?: 'stripe',
                'assinatura_externa_id' => $pedido->gateway_referencia ?: ('sub_' . $pedido->id),
                'status' => 'ativa',
                'valor_cobrado' => $pedido->valor_final,
                'ciclo_meses' => max(1, (int) $pedido->ciclo_meses),
                'desconto_ciclo_percentual' => $pedido->desconto_ciclo_percentual ?? 0,
                'renovacao_automatica' => (bool) $pedido->renovacao_automatica,
                'proxima_cobranca' => now()->addMonths(max(1, (int) $pedido->ciclo_meses))->toDateString(),
            ]);
        } else {
            app(TenantContext::class)->runAs((int) $pedido->empresa_id, function () use ($dados, $pedido) {
                $usuario = Usuario::withoutGlobalScopes()
                    ->where('empresa_id', $pedido->empresa_id)
                    ->where('adm', 1)
                    ->first();
                if ($usuario) {
                    $usuario->login = $dados['login'];
                    $usuario->senha = PasswordService::hash($dados['senha']);
                    $usuario->troca_senha_obrigatoria = false;
                    $usuario->ativo = 1;
                    $usuario->save();
                }
            });
            Empresa::where('id', $pedido->empresa_id)->update(['status' => true, 'mensagem_bloqueio' => '']);
        }

        $pedido->status = 'ativo';
        $pedido->ativado_em = now();
        $pedido->save();

        if ($this->ehEnterpriseIot($pedido->plano)) {
            AuditService::registrar('enterprise_iot_ciencia_equipamentos_ativada', get_id_user(), $pedido->empresa_id, 'saas_pedidos_adesao', $pedido->id, [
                'plano_id' => $pedido->plano_id,
                'versao_ciencia' => config('enterprise_iot.versao_ciencia'),
            ]);
        }

        $waService->disparar('plano_pago_boas_vindas', $pedido->whatsapp, [
            'nome' => !empty($dados['dono_nome']) ? $dados['dono_nome'] : ($pedido->nome_fantasia ?: $pedido->razao_social),
            'cervejaria' => $pedido->nome_fantasia ?: $pedido->razao_social,
            'plano' => $pedido->plano?->nome ?? 'LughBier',
            'login' => $dados['login'],
            'link_acesso' => url('/login'),
        ], ['empresa_id' => $pedido->empresa_id], "pago_boas_vindas_ped_{$pedido->id}");

        return redirect('/login')->with('flash_sucesso', 'Conta ativada! Faça login com o usuário e senha que você acabou de criar.');
    }
}
