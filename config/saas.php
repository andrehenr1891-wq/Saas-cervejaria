<?php

return [
    'nome_produto' => env('NOME_PRODUTO', 'BREWOPS'),
    'categoria' => 'Brewery Operations Platform',
    'slogan' => 'Gestão inteligente. Cervejarias conectadas.',
    'dominio_plataforma' => env('DOMINIO_PLATAFORMA', 'localhost'),
    'storage_disk' => env('TENANT_STORAGE_DISK', env('BLOB_READ_WRITE_TOKEN') ? 'vercel_blob' : env('FILESYSTEM_DISK', 'local')),
    'vercel_blob_token' => env('BLOB_READ_WRITE_TOKEN'),

    'planos' => [
        'vitrine' => [
            'nome' => 'Vitrine',
            'recursos' => ['site', 'catalogo', 'orcamentos'],
        ],
        'eventos' => [
            'nome' => 'Eventos',
            'recursos' => ['site', 'catalogo', 'orcamentos', 'barris', 'chopeiras', 'reservas'],
        ],
        'completo' => [
            'nome' => 'Completo',
            'recursos' => [
                'site', 'catalogo', 'orcamentos',
                'barris', 'chopeiras', 'reservas',
                'producao', 'financeiro', 'revendedores',
                'taplist', 'tap_iot', 'precificacao', 'alertas',
            ],
        ],
    ],
];
