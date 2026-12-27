# Auditoria de Prontidão Comercial e Guia de Deploy na Vercel — BrewFlow

## 1. Diagnóstico de Prontidão para Comercialização

### O que está 100% pronto no software
- **Multi-tenancy & Segurança:** Isolamento estrito por `empresa_id` (`BelongsToTenant` + `TenantScope` fail-closed), `TenantStorage` isolado por tenant (local ou S3/R2), `TenantCache`, senhas com hash moderno (`PasswordService`), 2FA TOTP (`TwoFactorService`), headers de segurança HTTP (`SecurityHeadersMiddleware`), rate limiting em rotas públicas (`/login/request` e `/leads/capturar`), trilha de auditoria (`AuditService`) e proteção CSRF/XSS.
- **Plataforma (Super Admin `/admin`, `/admin/financeiro`, `/admin/marketing`):**
  - Conta da plataforma isolada (`eh_plataforma = true`), nunca contabilizada como cervejaria cliente.
  - Gestão de cervejarias, planos comerciais, credenciais criptografadas de gateways (`Asaas`, `Mercado Pago`, `Stripe`, `Pagar.me`), MRR/ARR/Churn, faturas, cupons (`saas_cupons`), funil de leads (`saas_leads`) e campanhas de reativação (*Win-Back*).
- **Operação das Cervejarias:**
  - Site público com domínio próprio, editor avançado em 5 abas, central de leads (`/site/solicitacoes`) com conversão em 1 clique, módulo completo de Chope & Eventos (barris, chopeiras, acessórios, QR Code mobile com modo offline, rota de entregas, agenda unificada, proposta PDF/WhatsApp), Produção Cervejeira (tanques, OPs, perdas, rastreabilidade e estoque de insumos), Financeiro/DRE/Conciliação CSV/OFX, CRM de clientes e Portal B2B de revendedores.
- **Conformidade Legal Inicial:**
  - Páginas públicas `/termos-de-uso` e `/privacidade-plataforma` (LGPD), gate 18+ e consumo responsável nos sites das cervejarias, e bloqueio fiscal (`fiscal_validado_contador = false`) até validação contábil.

### O que ainda exige ação antes de cobrar clientes reais (Fora do Código / Infra)
1. **Licenciamento do Código Legado:** Confirmar formalmente o direito de alteração e comercialização SaaS antes de publicar em produção (regra do `AGENTS.md`).
2. **Revisão Jurídica & Contábil:** Validar os textos de `/termos-de-uso` e `/privacidade-plataforma` com advogado, e habilitar emissão fiscal (NF-e/NFC-e) somente após integração e validação com contador.
3. **Infraestrutura Externa para Produção Serverless (Vercel):**
   - **Banco de dados gerenciado:** MySQL 8.4 LTS externo com TLS (ex.: PlanetScale, Aiven, AWS RDS, Railway) — nunca SQLite em disco efêmero.
   - **Object Storage:** Bucket **Cloudflare R2** ou **AWS S3** (`TENANT_STORAGE_DISK=s3`) para que logos, banners e fotos sobrevivam entre invocações serverless.
   - **Domínios Próprios dos Tenants:** Na Vercel, o Caddy local não roda junto à função serverless; para domínios customizados (`www.cervejaria.com.br`), integrar a **Vercel Domains API** ou manter um proxy Caddy dedicado apontando para a aplicação.
   - **Cron / Filas:** Configurar **Vercel Cron** ou worker externo para processar filas (`QUEUE_CONNECTION=database`) e alertas recorrentes.

---

## 2. Arquivos Criados para Hospedagem na Vercel
- `vercel.json`: roteamento para `api/index.php` (`vercel-php@0.7.2`), ativos estáticos (`/favicon.svg`, `/manifest.json`, `/sw.js`) e variáveis serverless (`VIEW_COMPILED_PATH=/tmp/views`, `LOG_CHANNEL=stderr`, `SESSION_DRIVER=database`, `CACHE_STORE=database`).
- `api/index.php`: cria `/tmp/views`, `/tmp/cache`, `/tmp/sessions` e encaminha ao `public/index.php`.
- `.vercelignore`: exclui `.git`, `tests/`, logs e caches locais do bundle.
- `bootstrap/app.php`: `$middleware->trustProxies(at: '*')` para reconhecer `HTTPS` e host real atrás da borda da Vercel.
- `App\Support\TenantStorage`: suporte a `TENANT_STORAGE_DISK=s3` mantendo prefixo `tenants/{empresa_id}/...` e streaming seguro via `TenantStorage::response()`.

---

## 3. Passo a Passo para Deploy na Vercel
1. Provisione um **MySQL 8.4 LTS** gerenciado e um bucket **Cloudflare R2 / AWS S3**.
2. No painel da Vercel, importe o repositório `Saas-cervejaria` apontando o **Root Directory** para `saas-cervejarias`.
3. Configure as variáveis de ambiente na Vercel:
   - `APP_KEY` (gerar nova chave com `php artisan key:generate --show`)
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://seu-dominio.vercel.app`
   - `NOME_PRODUTO=BrewFlow`, `DOMINIO_PLATAFORMA=seu-dominio.vercel.app`
   - `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
   - `TENANT_STORAGE_DISK=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`
4. Execute as migrações e crie o usuário Super Admin apontando para o banco de produção:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan saas:criar-admin admin "SuaSenhaForte@2026"
   ```
5. Faça o deploy (`vercel --prod`) e valide `/`, `/termos-de-uso`, `/login` e `/admin`.
