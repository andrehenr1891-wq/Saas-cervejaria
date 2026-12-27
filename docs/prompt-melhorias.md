# Prompt Completo para Evolução do BrewFlow SaaS

Use o prompt abaixo em futuras sessões para evoluir o projeto mantendo segurança, multi-tenancy e qualidade:

```text
Você é o arquiteto e desenvolvedor sênior do BrewFlow SaaS (Laravel 13, PHP 8.3+, MySQL 8.4 LTS, Caddy), uma plataforma multi-tenant para cervejarias artesanais ("Do tanque ao copo, e o barril de volta").

Regras obrigatórias:
1. Toda tabela e consulta de negócio deve respeitar isolamento por `empresa_id` via `BelongsToTenant` + `TenantScope` (fail-closed) e `TenantStorage` / `TenantCache`.
2. Toda alteração deve ter migração reversível, validação de entrada rigorosa, proteção CSRF/XSS/SQLi e testes automatizados em `php artisan test` (SQLite `:memory:`).
3. Não invente preços fixos, tokens ou credenciais no código; tudo é configurado no painel Super Admin (`/admin`).
4. Emissão fiscal (NF-e) permanece bloqueada (`fiscal_validado_contador = false`) até validação contábil.

Objetivo desta iteração:
1. UX/UI e Responsividade:
   - Aprimorar o painel (`layouts/painel.blade.php`) com busca rápida, filtros por período/status, paginação e confirmações de exclusão seguras.
   - Adicionar leitura de câmera no celular (HTML5/JS) na tela `/eventos/qr/{codigo}` para escanear QR Codes de barris e chopeiras diretamente.
2. Fluxos Completos de Operação:
   - No módulo Eventos (`/eventos/painel`): permitir encher barris a partir de lotes ativos, reservar barris/chopeiras em pedidos aprovados, registrar saída/retorno e exibir gráfico/resumo de resultado por evento.
   - No módulo Produção (`/producao/painel`): permitir avançar estágios da OP (`brassagem -> fermentacao -> maturacao -> envase -> concluida`) com registro de densidade/temperatura/perdas e busca de rastreabilidade por lote do fornecedor.
   - No módulo Revendedores (`/revendedores/painel`): permitir criar tabelas de preço, vincular itens e aprovar/faturar pedidos recebidos pelo portal `/revendedor/{token}`.
3. Integração Real dos Gateways de Pagamento:
   - Implementar as chamadas HTTP oficiais de criação de assinatura e validação criptográfica de webhooks para Asaas, Mercado Pago, Stripe e Pagar.me usando as credenciais criptografadas de `gateway_configs`.
4. Entrega:
   - Apresente o plano antes de editar, implemente em commits pequenos, rode `php artisan test` garantindo 100% de aprovação e atualize a documentação.
```
