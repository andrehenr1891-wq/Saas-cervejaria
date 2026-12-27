<?php

// Entrypoint serverless da Vercel: garante diretórios graváveis em /tmp e encaminha ao Laravel.
foreach (['/tmp/views', '/tmp/cache', '/tmp/sessions'] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

require __DIR__ . '/../public/index.php';
