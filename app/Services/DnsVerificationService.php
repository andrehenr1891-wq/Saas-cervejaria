<?php

namespace App\Services;

use App\Models\Dominio;

class DnsVerificationService
{
    /**
     * Verifica registro TXT `_saas-verificacao.<host>` contendo o token_verificacao.
     * Aceita resolver injetável para testes determinísticos.
     */
    public function verificar(Dominio $dominio, ?callable $txtResolver = null): bool
    {
        $txtHost = '_saas-verificacao.' . preg_replace('/^www\./i', '', $dominio->host);
        $resolver = $txtResolver ?? static fn (string $h): array => @dns_get_record($h, DNS_TXT) ?: [];

        $records = $resolver($txtHost);
        foreach ($records as $rec) {
            $txt = is_array($rec) ? ($rec['txt'] ?? '') : (string) $rec;
            if (hash_equals($dominio->token_verificacao, trim($txt))) {
                $dominio->situacao = 'verificado';
                $dominio->verificado_em = now();
                $dominio->save();
                return true;
            }
        }

        return false;
    }
}
