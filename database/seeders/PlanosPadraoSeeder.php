<?php

namespace Database\Seeders;

use App\Models\Plano;
use Illuminate\Database\Seeder;

class PlanosPadraoSeeder extends Seeder
{
    public function run(): void
    {
        $todosModulos = array_fill_keys(array_keys(Plano::MODULOS_DISPONIVEIS), true);
        $falseModulos = array_fill_keys(array_keys(Plano::MODULOS_DISPONIVEIS), false);

        $basicoModulos = array_merge($falseModulos, [
            'site_publico' => true,
            'produtos' => true,
            'clientes_crm' => true,
            'taplist' => true,
        ]);

        $eventosModulos = array_merge($basicoModulos, [
            'eventos_barris' => true,
            'alertas' => true,
        ]);

        $completoModulos = array_merge($eventosModulos, [
            'producao' => true,
            'insumos' => true,
            'precificacao' => true,
            'financeiro' => true,
            'revendedores' => true,
        ]);

        $planos = [
            [
                'slug' => 'basico-gratuito',
                'nome' => 'Básico Gratuito',
                'valor' => 0.00,
                'intervalo_dias' => 30,
                'descricao' => 'Presença digital, catálogo de cervejas, clientes e Taplist ao vivo (uso único).',
                'visivel' => true,
                'modo_liberacao' => 'aprovacao_admin',
                'config' => [
                    'modulos' => $basicoModulos,
                    'permite_recorrencia' => false,
                    'permite_renovacao' => false,
                    'descontos_ciclos' => ['trimestral_3m' => 0, 'semestral_6m' => 0, 'anual_12m' => 0],
                ],
            ],
            [
                'slug' => 'eventos',
                'nome' => 'Eventos',
                'valor' => (float) env('PLANO_EVENTOS_VALOR', 149.00),
                'intervalo_dias' => 30,
                'descricao' => 'Tudo do Básico + barris, chopeiras, prevenção de reserva dupla e agenda unificada.',
                'visivel' => true,
                'modo_liberacao' => 'automatico_pagamento',
                'config' => [
                    'modulos' => $eventosModulos,
                    'permite_recorrencia' => true,
                    'permite_renovacao' => true,
                    'descontos_ciclos' => ['trimestral_3m' => 5, 'semestral_6m' => 10, 'anual_12m' => 15],
                ],
            ],
            [
                'slug' => 'completo',
                'nome' => 'Completo',
                'valor' => (float) env('PLANO_COMPLETO_VALOR', 299.00),
                'intervalo_dias' => 30,
                'descricao' => 'Tudo do Eventos + produção, tanques, insumos, precificação, DRE e portal B2B.',
                'visivel' => true,
                'modo_liberacao' => 'automatico_pagamento',
                'config' => [
                    'modulos' => $completoModulos,
                    'permite_recorrencia' => true,
                    'permite_renovacao' => true,
                    'descontos_ciclos' => ['trimestral_3m' => 5, 'semestral_6m' => 10, 'anual_12m' => 20],
                ],
            ],
            [
                'slug' => 'enterprise-iot',
                'nome' => 'Enterprise IoT',
                'valor' => (float) env('PLANO_ENTERPRISE_VALOR', 499.00),
                'intervalo_dias' => 30,
                'descricao' => 'Sistemas Chopeira ESP32 (PIX/Cartão), Wi-Fi Plug & Play, API Mobile, documentação e suporte técnico de montagem (equipamentos físicos não inclusos).',
                'visivel' => true,
                'modo_liberacao' => 'automatico_pagamento',
                'config' => [
                    'modulos' => $todosModulos,
                    'permite_recorrencia' => true,
                    'permite_renovacao' => true,
                    'descontos_ciclos' => ['trimestral_3m' => 10, 'semestral_6m' => 15, 'anual_12m' => 25],
                ],
            ],
        ];

        foreach ($planos as $p) {
            Plano::firstOrCreate(
                ['slug' => $p['slug']],
                array_merge([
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
                    'img' => '',
                    'maximo_usuario_simultaneo' => -1,
                    'armazenamento' => 5000,
                    'api_sieg' => false,
                ], $p)
            );
        }
    }
}
