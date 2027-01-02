<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="/images/lughbier-logo.png">
    <title>{{ $titulo }} — LughBier</title>
    <style>
        body { margin: 0; font-family: 'Inter', system-ui, -apple-system, sans-serif; background: #F5F7FA; color: #07172E; line-height: 1.7; }
        header { background: #07172E; color: #FFFFFF; padding: 1rem 1.25rem; border-bottom: 1px solid #1D355B; }
        .wrap { max-width: 860px; margin: 2rem auto; padding: 2rem; background: #FFFFFF; border-radius: 12px; border: 1px solid #DCE3EC; }
        a { color: #08C6D1; font-weight: 600; text-decoration: none; }
    </style>
</head>
<body>
<header>
    <div style="max-width:860px;margin:0 auto;display:flex;justify-content:space-between;align-items:center;">
        @include('components.logo', ['size' => 'sm', 'theme' => 'dark', 'showSlogan' => false])
        <a href="/" style="color:#08C6D1;">Voltar ao início</a>
    </div>
</header>
<div class="wrap">
    <h1>{{ $titulo }}</h1>
    @if($tipo === 'termos')
        <p>Estes Termos de Uso regulam a utilização da plataforma SaaS <strong>{{ config('saas.nome_produto') }}</strong> pelas cervejarias contratantes e seus usuários autorizados.</p>
        <h3>1. Objeto e Isolamento de Dados</h3>
        <p>Cada cervejaria contratante opera em ambiente lógico isolado por identificador de empresa, mantendo propriedade integral sobre seus dados comerciais, cadastros e arquivos.</p>
        <h3>2. Planos, Assinaturas e Cancelamento</h3>
        <p>Os recursos liberados seguem o plano contratado (Vitrine, Eventos ou Completo). A inadimplência recorrente pode suspender temporariamente o acesso operacional até regularização.</p>
        <h3>3. Obrigações Fiscais</h3>
        <p>A emissão de documentos fiscais eletrônicos (NF-e/NFC-e) permanece bloqueada até validação contábil expressa da cervejaria.</p>
        <h3>4. Plano Enterprise IoT — Software, Documentação e Equipamentos Físicos</h3>
        <p>{{ config('enterprise_iot.texto_aviso_intro') }}</p>
        <p><strong>{{ config('enterprise_iot.texto_aviso_destaque') }}</strong></p>
    @else
        <p>A <strong>{{ config('saas.nome_produto') }}</strong> trata os dados pessoais em conformidade com a Lei Geral de Proteção de Dados (Lei nº 13.709/2018 — LGPD).</p>
        <h3>1. Dados Coletados</h3>
        <p>Coletamos apenas dados estritamente necessários para operação do SaaS, autenticação segura (incluindo 2FA TOTP), faturamento e atendimento de solicitações comerciais.</p>
        <h3>2. Segurança e Auditoria</h3>
        <p>Senhas são protegidas com hash criptográfico moderno, credenciais de gateway são criptografadas em repouso e ações administrativas críticas são registradas em trilha de auditoria.</p>
        <h3>3. Direitos do Titular</h3>
        <p>O titular pode solicitar confirmação, correção ou eliminação de seus dados pessoais pelos canais oficiais da plataforma.</p>
    @endif
</div>
</body>
</html>
