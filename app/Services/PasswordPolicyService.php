<?php

namespace App\Services;

class PasswordPolicyService
{
    private const SENHAS_COMUNS = [
        '12345678',
        '123456789',
        '1234567890',
        'password',
        'password123',
        'admin123',
        'senha123',
        'qwerty123',
        'lughbier',
        'lughbier123',
        'cervejaria',
    ];

    /**
     * Valida força mínima da senha:
     * - Frases-senha com 12+ caracteres são aceitas diretamente (exceto senhas comuns).
     * - Senhas entre 8 e 11 caracteres exigem ao menos uma letra e um número.
     */
    public static function validar(string $senha): ?string
    {
        $len = mb_strlen($senha);
        if ($len < 8) {
            return 'A senha deve ter no mínimo 8 caracteres (recomendado 12+ caracteres ou frase-senha).';
        }

        if (in_array(mb_strtolower(trim($senha)), self::SENHAS_COMUNS, true)) {
            return 'Esta senha é muito comum e insegura. Escolha uma senha mais forte.';
        }

        if ($len < 12) {
            $temLetra = preg_match('/[a-zA-Z]/', $senha) === 1;
            $temNumero = preg_match('/\d/', $senha) === 1;
            if (!$temLetra || !$temNumero) {
                return 'Senhas com menos de 12 caracteres devem conter pelo menos letras e números.';
            }
        }

        return null;
    }
}
