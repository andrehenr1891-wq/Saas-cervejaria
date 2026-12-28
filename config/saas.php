<?php

return [
    'nome_produto' => env('NOME_PRODUTO', 'Maltaris'),
    'categoria' => 'Brewery Operations Platform',
    'slogan' => 'Gestão inteligente. Cervejarias conectadas.',
    'dominio_plataforma' => env('DOMINIO_PLATAFORMA', 'localhost'),
    'storage_disk' => env('TENANT_STORAGE_DISK', env('BLOB_READ_WRITE_TOKEN') ? 'vercel_blob' : env('FILESYSTEM_DISK', 'local')),
    'vercel_blob_token' => env('BLOB_READ_WRITE_TOKEN'),

    'planos' => [
        'basico-gratuito' => [
            'nome' => 'Básico Gratuito',
            'recursos' => ['site', 'site_publico', 'catalogo', 'produtos', 'orcamentos', 'clientes', 'clientes_crm', 'taplist'],
        ],
        'vitrine' => [
            'nome' => 'Básico Gratuito',
            'recursos' => ['site', 'site_publico', 'catalogo', 'produtos', 'orcamentos', 'clientes', 'clientes_crm', 'taplist'],
        ],
        'eventos' => [
            'nome' => 'Eventos',
            'recursos' => ['site', 'site_publico', 'catalogo', 'produtos', 'orcamentos', 'clientes', 'clientes_crm', 'taplist', 'barris', 'chopeiras', 'reservas', 'eventos_barris', 'alertas'],
        ],
        'completo' => [
            'nome' => 'Completo',
            'recursos' => [
                'site', 'site_publico', 'catalogo', 'produtos', 'orcamentos', 'clientes', 'clientes_crm',
                'barris', 'chopeiras', 'reservas', 'eventos_barris', 'alertas',
                'producao', 'insumos', 'precificacao', 'financeiro', 'revendedores',
                'taplist',
            ],
        ],
        'enterprise-iot' => [
            'nome' => 'Enterprise IoT',
            'recursos' => [
                'site', 'site_publico', 'catalogo', 'produtos', 'orcamentos', 'clientes', 'clientes_crm',
                'barris', 'chopeiras', 'reservas', 'eventos_barris', 'alertas',
                'producao', 'insumos', 'precificacao', 'financeiro', 'revendedores',
                'taplist', 'tap_iot', 'api_mobile',
            ],
        ],
    ],
];
