<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plano extends Model
{
    protected $table = 'planos';

    public const MODULOS_DISPONIVEIS = [
        'site_publico' => 'Site Público & Domínio Próprio',
        'clientes_crm' => 'Clientes & CRM',
        'produtos' => 'Produtos & Catálogo',
        'eventos_barris' => 'Chope, Barris, Chopeiras & Eventos',
        'producao' => 'Produção, Tanques & Lotes',
        'insumos' => 'Estoque de Insumos',
        'financeiro' => 'Financeiro, DRE & Conciliação',
        'revendedores' => 'Portal de Revendedores B2B',
        'api_mobile' => 'API Mobile & PWA',
        'taplist' => 'Taplist Digital & TV',
        'tap_iot' => 'Chopeira ESP32 & IoT',
        'precificacao' => 'Simulador de Custo & Precificação',
        'alertas' => 'Central de Alertas Operacionais',
    ];

    public const RECURSO_MAP = [
        'site' => 'site_publico',
        'orcamentos' => 'site_publico',
        'clientes' => 'clientes_crm',
        'catalogo' => 'produtos',
        'produtos' => 'produtos',
        'barris' => 'eventos_barris',
        'chopeiras' => 'eventos_barris',
        'reservas' => 'eventos_barris',
        'eventos_barris' => 'eventos_barris',
        'producao' => 'producao',
        'insumos' => 'insumos',
        'financeiro' => 'financeiro',
        'revendedores' => 'revendedores',
        'api_mobile' => 'api_mobile',
        'taplist' => 'taplist',
        'tap_iot' => 'tap_iot',
        'precificacao' => 'precificacao',
        'alertas' => 'alertas',
    ];

    protected $fillable = [
        'nome', 'slug', 'valor', 'maximo_clientes', 'maximo_produtos', 'maximo_fornecedores',
        'maximo_nfes', 'maximo_nfces', 'maximo_cte', 'maximo_mdfe', 'maximo_evento',
        'maximo_usuario', 'delivery', 'perfil_id', 'descricao', 'img', 'intervalo_dias',
        'visivel', 'modo_liberacao', 'config', 'maximo_usuario_simultaneo', 'armazenamento', 'api_sieg',
    ];

    protected $casts = [
        'visivel' => 'boolean',
        'config' => 'array',
    ];

    public function permiteRecurso(string $recurso): bool
    {
        $modulos = $this->config['modulos'] ?? null;
        if (!is_array($modulos)) {
            return true;
        }

        $chave = self::RECURSO_MAP[$recurso] ?? $recurso;
        return !empty($modulos[$chave]);
    }

    public function modulosAtivosNomes(): array
    {
        $modulos = $this->config['modulos'] ?? null;
        if (!is_array($modulos)) {
            return array_values(self::MODULOS_DISPONIVEIS);
        }

        $ativos = [];
        foreach (self::MODULOS_DISPONIVEIS as $chave => $label) {
            if (!empty($modulos[$chave])) {
                $ativos[] = $label;
            }
        }
        return $ativos;
    }

    private static array $tenantRecursosCache = [];

    public static function limparCacheMemoria(): void
    {
        self::$tenantRecursosCache = [];
    }

    public static function tenantPermite(string $recurso): bool
    {
        if (!empty(session('user_logged')['super']) && !session('impersonator_user_logged')) {
            return true;
        }

        $empresaId = (int) (app(\App\Support\TenantContext::class)->empresaId() ?? (session('user_logged')['empresa'] ?? 0));
        $cacheKey = $empresaId . '|' . (session('impersonator_user_logged') ? 'imp' : 'std');

        if (!isset(self::$tenantRecursosCache[$cacheKey])) {
            $planoEmpresa = PlanoEmpresa::orderByDesc('id')->first();
            $plano = $planoEmpresa ? self::find($planoEmpresa->plano_id) : null;

            if ($plano && is_array($plano->config['modulos'] ?? null)) {
                self::$tenantRecursosCache[$cacheKey] = ['tipo' => 'plano', 'plano' => $plano];
            } else {
                $site = SiteConfig::first();
                $planoSlug = $site->config['plano_slug'] ?? 'completo';
                self::$tenantRecursosCache[$cacheKey] = [
                    'tipo' => 'slug',
                    'recursos' => config("saas.planos.{$planoSlug}.recursos", []),
                ];
            }
        }

        $entry = self::$tenantRecursosCache[$cacheKey];
        if ($entry['tipo'] === 'plano') {
            return $entry['plano']->permiteRecurso($recurso);
        }

        if (in_array($recurso, $entry['recursos'], true)) {
            return true;
        }

        $chave = self::RECURSO_MAP[$recurso] ?? $recurso;
        return in_array($chave, $entry['recursos'], true);
    }

    public function ehGratuito(): bool
    {
        return (float) $this->valor <= 0;
    }

    public function permiteRecorrencia(): bool
    {
        if ($this->ehGratuito()) {
            return false;
        }
        return (bool) ($this->config['permite_recorrencia'] ?? true);
    }

    public function descontoCiclo(int $meses): float
    {
        if ($this->ehGratuito() || !in_array($meses, [3, 6, 12], true)) {
            return 0.0;
        }
        $key = match ($meses) {
            3 => 'trimestral_3m',
            6 => 'semestral_6m',
            12 => 'anual_12m',
        };
        $pct = (float) ($this->config['descontos_ciclos'][$key] ?? 0);
        return max(0.0, min(95.0, $pct));
    }

    public function calcularValorCiclo(int $meses): array
    {
        $mesesValido = in_array($meses, [1, 3, 6, 12], true) ? $meses : 1;
        if ($this->ehGratuito()) {
            return [
                'ciclo_meses' => 1,
                'valor_bruto' => 0.0,
                'desconto_percentual' => 0.0,
                'valor_final' => 0.0,
            ];
        }

        $bruto = round((float) $this->valor * $mesesValido, 2);
        $desconto = $this->descontoCiclo($mesesValido);
        $final = round($bruto * (1 - ($desconto / 100)), 2);

        return [
            'ciclo_meses' => $mesesValido,
            'valor_bruto' => $bruto,
            'desconto_percentual' => $desconto,
            'valor_final' => $final,
        ];
    }
}
