# Plataforma SaaS Multi-Tenant para Cervejarias (Laravel 13 Limpo)

Projeto **100% próprio** em **Laravel 13 + PHP 8.3+ + MySQL 8.4 LTS + Caddy**, construído apenas com os módulos das Fases 1 a 6 (sem código legado de terceiros).

## Como rodar (GitHub Codespaces ou Docker)

1. Suba **apenas a pasta `saas-cervejarias/`** para um repositório Git (sem `vendor/` e sem `.env`).
2. Abra no **GitHub Codespaces** (ou rode `docker compose up -d --build` em uma máquina com Docker).
3. O ambiente executa `bash scripts/init-dev-env.sh` automaticamente, gera `.env` com `APP_KEY` e senha aleatória do MySQL, aplica as migrações e expõe o preview na porta **8080**.
4. Para rodar todos os testes automatizados:
   ```bash
   php artisan test
   ```
5. Para testar backup e restauração do banco:
   ```bash
   bash scripts/backup-db.sh
   bash scripts/restore-test.sh
   ```

## Configuração Pós-Desenvolvimento (Painel Admin `/admin`)
- **Gateways de Pagamento** (`Asaas`, `Mercado Pago`, `Stripe`, `Pagar.me`): configurar tokens e segredos de webhook em `/admin/gateways`.
- **Planos e Valores**: criar e configurar modelos e preços de planos em `/admin/planos`.
- **NF-e**: bloqueada por padrão (`fiscal_validado_contador = false`) até validação contábil.
