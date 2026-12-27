<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditService
{
    /**
     * Registra evento de auditoria de segurança/negócio.
     */
    public static function registrar(
        string $acao,
        ?int $usuarioId = null,
        ?int $empresaId = null,
        ?string $entidade = null,
        ?int $entidadeId = null,
        array $detalhes = []
    ): void {
        try {
            $request = request();
            AuditLog::create([
                'empresa_id' => $empresaId,
                'usuario_id' => $usuarioId,
                'acao' => $acao,
                'entidade' => $entidade,
                'entidade_id' => $entidadeId,
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
                'detalhes' => $detalhes ?: null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Falha ao gravar audit_log: ' . $e->getMessage());
        }
    }
}
