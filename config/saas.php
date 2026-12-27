<?php

return [
    'nome_produto' => env('NOME_PRODUTO', 'Cervejaria SaaS'),
    'dominio_plataforma' => env('DOMINIO_PLATAFORMA', 'localhost'),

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
            ],
        ],
    ],
];
