<?php

namespace App\Services;

use App\Models\Dominio;
use App\Models\Empresa;
use App\Models\PerfilAcesso;
use App\Models\Plano;
use App\Models\PlanoEmpresa;
use App\Models\SiteConfig;
use App\Models\Usuario;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CervejariaOnboardingService
{
    public const PERFIS_PADRAO = [
        'dono' => ['*'],
        'vendas' => ['/clientes', '/orcamentoVenda', '/vendas', '/frenteCaixa'],
        'producao' => ['/produtos', '/estoque', '/apontamentoProducao'],
        'estoque' => ['/produtos', '/estoque', '/compraFiscal', '/compraManual'],
        'financeiro' => ['/contaPagar', '/contaReceber', '/fluxoCaixa', '/dre'],
        'entregador' => ['/vendas', '/locacao'],
    ];

    /**
     * Cadastra empresa, perfis padrão, plano, usuário dono e site inicial em transação única.
     */
    public function registrar(array $dados): array
    {
        return app(TenantContext::class)->withoutTenant(function () use ($dados) {
            return DB::transaction(function () use ($dados) {
                $empresa = Empresa::create([
                    'nome' => $dados['nome_fantasia'] ?? $dados['razao_social'],
                    'razao_social' => $dados['razao_social'],
                    'nome_fantasia' => $dados['nome_fantasia'] ?? $dados['razao_social'],
                    'cpf_cnpj' => $dados['cpf_cnpj'],
                    'email' => $dados['email'],
                    'telefone' => $dados['telefone'] ?? '',
                    'cidade_id' => $dados['cidade_id'],
                    'rua' => $dados['rua'] ?? '',
                    'numero' => $dados['numero'] ?? 'S/N',
                    'bairro' => $dados['bairro'] ?? '',
                    'cep' => $dados['cep'] ?? '',
                    'status' => 1,
                    'permissao' => json_encode([]),
                    'hash' => Str::random(30),
                ]);

                $perfis = [];
                foreach (self::PERFIS_PADRAO as $nomePerfil => $permissoes) {
                    $perfis[$nomePerfil] = PerfilAcesso::create([
                        'empresa_id' => $empresa->id,
                        'nome' => $nomePerfil,
                        'permissao' => json_encode($permissoes),
                    ]);
                }

                $planoId = $dados['plano_id'] ?? Plano::query()->value('id');
                $planoEmpresa = null;
                if ($planoId) {
                    $planoEmpresa = PlanoEmpresa::create([
                        'empresa_id' => $empresa->id,
                        'plano_id' => $planoId,
                        'expiracao' => $dados['expiracao'] ?? now()->addDays(30)->format('Y-m-d'),
                    ]);
                }

                $planoSlug = (string) ($dados['plano_slug'] ?? 'basico-gratuito');
                $exigeTrocaInicial = array_key_exists('troca_senha_obrigatoria', $dados)
                    ? (bool) $dados['troca_senha_obrigatoria']
                    : in_array($planoSlug, ['basico-gratuito', 'basico', 'gratuito', 'vitrine'], true);

                $usuarioDono = Usuario::create([
                    'empresa_id' => $empresa->id,
                    'nome' => $dados['dono_nome'],
                    'login' => $dados['dono_login'],
                    'email' => $dados['dono_email'] ?? $dados['email'],
                    'senha' => PasswordService::hash($dados['dono_senha']),
                    'troca_senha_obrigatoria' => $exigeTrocaInicial,
                    'adm' => 1,
                    'ativo' => 1,
                    'permissao' => json_encode(self::PERFIS_PADRAO['dono']),
                    'img' => '',
                    'tema' => 1,
                    'caixa_livre' => 0,
                    'permite_desconto' => 1,
                ]);

                $baseSlug = Str::slug($dados['slug'] ?? ($dados['nome_fantasia'] ?? $dados['razao_social']));
                $slug = $baseSlug ?: ('cervejaria-' . $empresa->id);
                if (SiteConfig::withoutGlobalScopes()->where('slug', $slug)->exists()) {
                    $slug .= '-' . $empresa->id;
                }

                $siteConfig = SiteConfig::create([
                    'empresa_id' => $empresa->id,
                    'slug' => $slug,
                    'titulo' => $dados['nome_fantasia'] ?? $dados['razao_social'],
                    'modelo' => $dados['modelo_site'] ?? 'classico',
                    'ativo' => true,
                    'config' => [
                        'plano_slug' => $dados['plano_slug'] ?? 'basico-gratuito',
                    ],
                ]);

                $dominioBase = config('saas.dominio_plataforma', 'localhost');
                Dominio::create([
                    'empresa_id' => $empresa->id,
                    'host' => "{$slug}.{$dominioBase}",
                    'tipo' => 'subdominio',
                    'token_verificacao' => Str::random(32),
                    'situacao' => 'verificado',
                    'principal' => true,
                    'redirecionar_www' => false,
                    'verificado_em' => now(),
                ]);

                AuditService::registrar(
                    'cervejaria_cadastrada',
                    $usuarioDono->id,
                    $empresa->id,
                    'empresas',
                    $empresa->id,
                    ['slug' => $slug]
                );

                return compact('empresa', 'usuarioDono', 'perfis', 'planoEmpresa', 'siteConfig');
            });
        });
    }
}
