# Auditoria Técnica e Funcional da Plataforma BrewFlow

## 1. Visão Geral do Produto
- **Produto:** BrewFlow — Plataforma SaaS multi-tenant para cervejarias artesanais (*"Do tanque ao copo, e o barril de volta"*).
- **Stack:** PHP 8.3+, Laravel 13, MySQL 8.4 LTS (testes automatizados em SQLite `:memory:`), Docker (app, db, queue, Caddy com TLS sob demanda).
- **Três Áreas Operacionais:**
  1. **Plataforma (Super Admin):** `/admin` — gestão de cervejarias, planos comerciais, gateways de pagamento, MRR/churn, logs de auditoria e impersonação auditada (conta da plataforma isolada via `eh_plataforma`, nunca contabilizada como cliente).
  2. **Painel da Cervejaria:** `/gestao/indicadores`, `/financeiro/painel`, `/clientes/painel`, `/produtos/painel`, `/eventos/painel`, `/eventos/entregas`, `/producao/painel`, `/revendedores/painel`, `/equipe/painel`, `/site/editor`, `/site/solicitacoes`, `/dominios/painel`, `/perfil`.
  3. **Site Público da Cervejaria:** resolvido dinamicamente por `ResolveTenantByHost` (`slug.{dominio}` ou domínio próprio verificado via DNS TXT), com 9 páginas, catálogo rico, galerias, depoimentos, pontos de venda, botão flutuante de WhatsApp, aviso 18+, consumo responsável e LGPD.

---

## 2. Auditoria de Segurança e Multi-Tenancy
| Controle | Implementação Auditada | Status |
|---|---|---|
| **Isolamento de Dados** | `BelongsToTenant` + `TenantScope` (fail-closed quando `enforce(true)` sem tenant) em modelos de negócio | Aprovado |
| **Arquivos e Mídia** | `TenantStorage` em `storage/app/tenants/{empresa_id}/...`; entrega pública via `GET /midia/{folder}/{filename}` restrita ao tenant do host | Aprovado |
| **Cache e Sessões** | `TenantCache` prefixado por `empresa_id`; sessão protegida por `VerificaEmpresa` e `impersonator_user_logged` auditado | Aprovado |
| **Autenticação & Senhas** | `PasswordService` (Bcrypt/Argon2id com rehash automático de legado) + `TwoFactorService` (TOTP) + `AuditLogger` | Aprovado |
| **Domínios & TLS** | `CaddyAskController` (`/internal/caddy/ask`) autorizando apenas domínios verificados e ativos; redirecionamento `www`/raiz | Aprovado |
| **Conformidade Fiscal** | `FiscalValidadoMiddleware` bloqueando emissão fiscal enquanto `fiscal_validado_contador = false` | Aprovado |
| **Proteção Web** | CSRF em formulários, validação rigorosa de entrada e uploads (`mimes:png,jpg,jpeg,webp`, máx. 4MB), escape XSS (`{{ }}`, 0 ocorrências de `{!! !!}` nas views) | Aprovado |
| **Consistência de Rotas** | 100% das rotas em `routes/web.php` validadas contra controllers e métodos existentes; fallback de marca padronizado para `BrewFlow` em `TwoFactorController` | Aprovado |

---

## 3. Auditoria Funcional por Módulo
1. **Super Admin (`/admin`):**
   - Dashboard com MRR, churn, inadimplência, gráfico de ativas/bloqueadas, busca por nome/CNPJ, criação e exclusão de cervejarias, bloqueio/ativação, validação fiscal, impersonação reversível, gestão de planos, credenciais criptografadas de gateways (`Asaas`, `Mercado Pago`, `Stripe`, `Pagar.me`) e logs de auditoria.
   - *Correção aplicada nesta auditoria:* removida paginação duplicada (`$empresas->links()`) que aparecia abaixo da tabela de planos em `resources/views/admin/index.blade.php`.
2. **Site Público & Captação de Leads (`/site/editor`, `/site/solicitacoes`):**
   - Editor em abas (Identidade/SEO, Banners Hero, Galerias Fábrica/Eventos, Catálogo com ABV/IBU/Harmonização, Pontos de Venda e Depoimentos).
   - Central de Leads (`/site/solicitacoes`) com filtro, atualização de status e conversão 1-clique em `PedidoEvento`.
   - *Melhoria aplicada nesta auditoria:* removidos textos provisórios da Landing Page (`resources/views/landing/index.blade.php`) quando sem planos cadastrados no banco e adicionada a seção *"Como o BrewFlow funciona na prática"* com descrição completa do produto.
3. **Chope & Eventos (`/eventos/painel`, `/eventos/entregas`, `/eventos/qr/{codigo}`, `/proposta/{token}`):**
   - Ciclo completo de barris (`vazio -> cheio -> reservado -> no_cliente -> a_higienizar -> vazio`), bloqueio de reserva dupla e lote vencido, manutenção preventiva de chopeiras, acessórios, comissões, PDF da proposta, link de aprovação com avaliação pós-evento, rota mobile de entregadores e leitura de QR Code por câmera.
4. **Produção Cervejeira (`/producao/painel`):**
   - Tanques, fichas técnicas, ordens de produção com estágios (`brassagem -> fermentacao -> maturacao -> envase -> concluida`), perdas, custo por litro e rastreabilidade por lote do fornecedor.
5. **Financeiro, Gestão & Revendedores (`/financeiro/painel`, `/gestao/indicadores`, `/revendedores/painel`):**
   - Contas a pagar/receber, conciliação CSV/OFX, DRE gerencial, exportação CSV/PDF, portal B2B de revendedores com tabela exclusiva e recompra em 1 clique, além de API REST (`/api/v1`).

---

## 4. Suíte de Testes Automatizados
Cobertura implementada em `tests/Unit/` e `tests/Feature/` (SQLite `:memory:`):
- `Unit/PasswordServiceTest`, `Unit/TwoFactorServiceTest`
- `Feature/AuthLoginTest`, `Feature/CervejariaOnboardingTest`, `Feature/MultiTenantIsolationTest`
- `Feature/DomainRoutingTest`, `Feature/SiteAvancadoTest`, `Feature/LeadsEntregasPerfilTest`
- `Feature/EventoChopeTest`, `Feature/ProducaoCervejeiraTest`, `Feature/GestaoCrescimentoTest`
- `Feature/BillingGatewaysTest`, `Feature/EvolucaoCompletaTest`, `Feature/FinanceiroDiferenciaisTest`
- `Feature/PainelCrudTest`, `Feature/BrewFlowLandingSuperAdminTest`

---

## 5. Roadmap de Evolução (Novas Fases Recomendadas)

### Fase 7 — Checkout Self-Service & Onboarding na Landing Page
- **Objetivo:** Permitir que novas cervejarias escolham um plano na Landing Page, preencham seus dados e concluam a assinatura recorrente via gateway (`Asaas`, `Mercado Pago`, `Stripe` ou `Pagar.me`) com provisionamento automático do painel e site inicial após confirmação do webhook.
- **Valor agregado:** Reduz atrito de vendas e automatiza a aquisição de novos clientes (PLG).

### Fase 8 — Estoque Inteligente de Insumos & Compras
- **Objetivo:** Controle de saldo de maltes, lúpulos, leveduras e embalagens por lote, baixa automática ao iniciar a brassagem, alerta de estoque mínimo e histórico de custo médio por insumo.
- **Valor agregado:** Evita ruptura de produção e refina automaticamente o custo real por litro produzido.

### Fase 9 — Modo Offline-First (PWA) para Entregadores
- **Objetivo:** Persistência local (IndexedDB + Service Worker) na rota `/eventos/entregas` e `/eventos/qr/{codigo}` para registrar entregas, recolhimentos e assinatura digital do cliente mesmo sem sinal de internet, sincronizando quando a conexão retornar.
- **Valor agregado:** Confiabilidade total em eventos rurais, sítios e galpões sem cobertura 4G/5G.

### Fase 10 — Módulo Fiscal Completo (NF-e / NFC-e) com Validação Contábil
- **Objetivo:** Integração fiscal habilitada exclusivamente para tenants com `fiscal_validado_contador = true`, emissão de NF-e de venda/remessa de chope em comodato, retorno de vasilhame e envio automático de XML/DANFE.
- **Valor agregado:** Fecha 100% da operação fiscal e contábil dentro do BrewFlow.

### Fase 11 — Clube de Assinaturas & Fidelidade B2C
- **Objetivo:** Assinatura mensal de kits/growlers diretamente no site público da cervejaria e programa de pontos por compras ou indicações de eventos.
- **Valor agregado:** Gera receita recorrente para as próprias cervejarias clientes da plataforma.
