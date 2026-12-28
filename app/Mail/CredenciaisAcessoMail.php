<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CredenciaisAcessoMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $razaoSocial,
        public readonly string $planoNome,
        public readonly string $login,
        public readonly string $senhaTemporaria,
        public readonly string $urlAcesso,
    ) {
    }

    public function build(): self
    {
        $html = "<h2>Bem-vindo à Maltaris!</h2>"
            . "<p>Sua solicitação para a cervejaria <strong>" . e($this->razaoSocial) . "</strong> no plano <strong>" . e($this->planoNome) . "</strong> foi aprovada.</p>"
            . "<p><strong>URL de acesso:</strong> <a href=\"" . e($this->urlAcesso) . "\">" . e($this->urlAcesso) . "</a><br>"
            . "<strong>Login:</strong> " . e($this->login) . "<br>"
            . "<strong>Senha temporária:</strong> " . e($this->senhaTemporaria) . "</p>"
            . "<p>Recomendamos alterar sua senha após o primeiro acesso em <em>Minha Conta &amp; 2FA</em>.</p>";

        return $this->subject('Maltaris — Acesso liberado para ' . $this->razaoSocial)
            ->html($html);
    }
}
