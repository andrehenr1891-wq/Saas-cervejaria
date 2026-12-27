<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Plano;
use App\Models\SaasBloqueioGratuito;
use App\Models\SaasPedidoAdesao;
use Illuminate\Http\Request;

class GratuitoAntiAbuseService
{
    public static function hashValor(string $valor): string
    {
        return hash_hmac('sha256', $valor, (string) config('app.key'));
    }

    public static function normalizarEmail(string $email): string
    {
        $email = strtolower(trim($email));
        if (!str_contains($email, '@')) {
            return $email;
        }
        [$local, $dominio] = explode('@', $email, 2);
        if (str_contains($local, '+')) {
            $local = explode('+', $local, 2)[0];
        }
        if (in_array($dominio, ['gmail.com', 'googlemail.com'], true)) {
            $local = str_replace('.', '', $local);
        }

        return "{$local}@{$dominio}";
    }

    public function verificarOuRegistrar(Request $request, array $dados, int $planoId): array
    {
        $cpfNorm = preg_replace('/\D/', '', (string) ($dados['cpf_cnpj'] ?? ''));
        $emailNorm = self::normalizarEmail((string) ($dados['email'] ?? ''));
        $whatsNorm = preg_replace('/\D/', '', (string) ($dados['whatsapp'] ?? ''));
        $ip = (string) ($request->ip() ?: '127.0.0.1');
        $deviceSeed = (string) ($request->cookie('brewops_device_id') ?: ($request->header('User-Agent') . '|' . $ip));

        $cpfHash = self::hashValor($cpfNorm);
        $emailHash = self::hashValor($emailNorm);
        $whatsHash = $whatsNorm !== '' ? self::hashValor($whatsNorm) : null;
        $ipHash = self::hashValor($ip);
        $dispHash = self::hashValor($deviceSeed);

        $existente = SaasBloqueioGratuito::where('excecao_liberada', false)
            ->where(function ($q) use ($cpfHash, $emailHash, $whatsHash, $ipHash, $dispHash) {
                $q->where('cpf_cnpj_hash', $cpfHash)
                    ->orWhere('email_normalizado_hash', $emailHash)
                    ->orWhere('ip_hash', $ipHash);
                if ($whatsHash) {
                    $q->orWhere('whatsapp_hash', $whatsHash);
                }
                if ($dispHash) {
                    $q->orWhere('dispositivo_hash', $dispHash);
                }
            })
            ->first();

        $empresaExistente = $cpfNorm !== '' && Empresa::where('cpf_cnpj', $dados['cpf_cnpj'])->exists();
        $pedidoGratuitoPrevio = SaasPedidoAdesao::whereHas('plano', fn ($q) => $q->where('valor', '<=', 0))
            ->where(function ($q) use ($dados) {
                $q->where('cpf_cnpj', $dados['cpf_cnpj'])
                    ->orWhere('email', $dados['email']);
            })
            ->exists();

        if ($existente || $empresaExistente || $pedidoGratuitoPrevio) {
            if ($existente) {
                $existente->increment('tentativas_bloqueadas');
            }
            AuditService::registrar('gratuito_bloqueio_antiabuso', null, null, 'planos', $planoId, [
                'ip_hash' => $ipHash,
                'cpf_hash' => $cpfHash,
            ]);

            return [
                'bloqueado' => true,
                'motivo' => 'O plano gratuito é limitado a 1 uso por cervejaria/dispositivo e não permite renovação. Escolha um plano pago para continuar.',
            ];
        }

        $bloqueio = SaasBloqueioGratuito::create([
            'cpf_cnpj_hash' => $cpfHash,
            'email_normalizado_hash' => $emailHash,
            'whatsapp_hash' => $whatsHash,
            'ip_hash' => $ipHash,
            'dispositivo_hash' => $dispHash,
            'plano_id' => $planoId,
            'tentativas_bloqueadas' => 0,
            'excecao_liberada' => false,
        ]);

        return ['bloqueado' => false, 'bloqueio' => $bloqueio];
    }
}
