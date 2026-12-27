# Identidade Visual e Design System — BREWOPS

- **Marca:** BREWOPS
- **Categoria:** Brewery Operations Platform
- **Slogan:** *Gestão inteligente. Cervejarias conectadas.*

## Paleta Oficial
| Aplicação | Cor | Hex |
|---|---|---|
| Fundo principal escuro | Azul-marinho | `#07172E` |
| Cor tecnológica | Ciano | `#08C6D1` |
| Destaques de produção | Âmbar | `#FFAE22` |
| Texto principal (escuro) | Branco | `#FFFFFF` |
| Texto secundário | Cinza | `#AAB6C5` |
| Fundo claro | Branco gelo | `#F5F7FA` |
| Superfícies | Branco | `#FFFFFF` |

## Versões do Logotipo (`resources/views/components/logo.blade.php` e `public/`)
1. **Horizontal (`variant: 'horizontal'`):** padrão para cabeçalho, login e landing page.
2. **Vertical (`variant: 'vertical'`):** ideal para telas de setup, cards centrais e apresentações.
3. **Símbolo isolado (`variant: 'symbol'`):** marca geométrica de lúpulo + arcos de conectividade.
4. **Monocromático (`variant: 'mono'`):** versão em cor única adaptável ao tema.
5. **Fundo escuro (`theme: 'dark'`):** texto `BREW` branco e `OPS` ciano `#08C6D1`.
6. **Fundo claro (`theme: 'light'`):** texto `BREW` azul-marinho `#07172E` e `OPS` ciano `#08C6D1`.
7. **Favicon (`public/favicon.svg`):** símbolo em fundo `#07172E`.
8. **Ícone App Mobile (`public/icon-app.svg`):** ícone PWA maskable em `#07172E`.

## Design System (`public/css/brewops-ds.css`)
- Suporte nativo a **Tema Claro** (`[data-theme="light"]`) e **Tema Escuro** (`[data-theme="dark"]`).
- Tokens padronizados para cards, tabelas responsivas, botões, inputs, badges, alertas e estados vazios.
