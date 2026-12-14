# Commerce Insights

Painel administrativo para processar e consultar compras, acompanhar indicadores comerciais e receber pedidos do WooCommerce.

Atende ao desafio da Arctron: API de compras idempotente, consultas autenticadas, indicadores, seed demonstrativo, webhook nativo WooCommerce e interface operacional.

## Funcionalidades

- Sessão de usuário (CSRF, cookie HttpOnly `CISESSID`, logout).
- `POST /api/v1/purchases` com API Key, independente da sessão.
- Listagem, filtros, detalhe e indicadores (visão geral, série temporal, rankings).
- Seed demonstrativo (`app:demo:seed`).
- Webhooks `order.created` e `order.updated` (HMAC), compras `WC-{orderId}`.
- Contrato OpenAPI 3.1 em `docs/openapi.yaml`.

## Stack

PHP 8.4, Symfony 7.4 LTS, Doctrine, PostgreSQL 17, bcmath. React 19, TypeScript, Vite, Tailwind CSS, TanStack Query, Recharts. Nginx, Docker Compose. Opcional: WordPress 7.2, WooCommerce 11.3.2, MariaDB 11.4.

## Arquitetura

Controllers HTTP delegam a casos de uso. Compras, clientes e produtos são módulos de domínio. Monetário usa **string decimal** e **bcmath** (sem float). A origem `api` e o HMAC WooCommerce não compartilham autenticação com a sessão. O Nginx só confia no proxy Vite (`172.30.30.20`) para `real_ip`; o Symfony não declara proxies genéricos.

## Instalação

Pré-requisitos: Docker Desktop, Compose v2, Git. PHP, Composer e Node rodam nos containers.

```powershell
Copy-Item .env.example .env
docker compose up --build
```

Defina senhas, `APP_SECRET`, `API_KEY` e `WOOCOMMERCE_WEBHOOK_SECRET` no `.env` (não versionado). `APP_DEBUG` padrão é `0`. `APP_ENV=dev` é exigido por `app:demo:seed`. Testes usam `APP_ENV=test` e `APP_DEBUG=1`.

Portas no host (loopback): `PUBLISH_BIND=127.0.0.1`. Padrão: frontend `5173`, API `8080`, WordPress `8081`. Altere `FRONTEND_PORT`, `API_PORT` e `WORDPRESS_PORT` se estiverem ocupadas.

- Frontend: `http://127.0.0.1:${FRONTEND_PORT:-5173}`
- API: `http://127.0.0.1:${API_PORT:-8080}`
- Health: `http://127.0.0.1:${API_PORT:-8080}/api/health`

O frontend encaminha `/api` à API. PostgreSQL e MariaDB não são publicados. Webhooks usam `http://nginx/...` na rede Compose.

## Primeiro usuário

Não há cadastro público. Comando interativo (senha oculta, mínimo 12 caracteres):

```powershell
docker compose exec backend php bin/console app:user:create
```

Fluxo: `GET /api/v1/auth/csrf` → `POST /api/v1/auth/login` com `_csrf_token` → cookie `CISESSID`. Logout: `POST /api/v1/auth/logout` com CSRF.

## Dados demonstrativos

```powershell
docker compose exec backend php bin/console app:demo:seed
```

Gera compras `DEMO-*` (idempotente). Opcional: `--as-of YYYY-MM-DD` (fuso `America/Sao_Paulo`).

## WooCommerce (opcional)

```powershell
docker compose --profile woocommerce up --build
```

Loja: `http://127.0.0.1:${WORDPRESS_PORT:-8081}`. O `wpcli` instala o plugin, webhooks nativos para `http://nginx/api/v1/webhooks/woocommerce` e o plugin de CPF. Pedidos `processing` ou `completed` em BRL geram `WC-{orderId}` (uma loja). `created` e `updated` do mesmo pedido resultam em uma compra. Apenas o host `nginx` é liberado para HTTP privado. Trocar a imagem Docker não atualiza sozinha o volume; `install.sh` executa `wp core update` e reinstala o plugin pinado.

## OpenAPI

Especificação: `docs/openapi.yaml`.

```powershell
npx --yes @redocly/cli@1.34.0 lint docs/openapi.yaml
```

Há avisos `operation-4xx-response` em `/api/health` e `/api/v1/auth/csrf` (não há 4xx nesses GET).

## Exemplos

Substitua a origem e os placeholders. Não use credenciais reais.

```powershell
curl.exe -s http://127.0.0.1:8080/api/health
curl.exe -sI http://127.0.0.1:8080/api/v1/purchases
```

O segundo deve responder `401` com `Cache-Control` contendo `no-store`.

```powershell
curl.exe -s http://127.0.0.1:8080/api/v1/auth/csrf
```

```powershell
curl.exe -s -X POST http://127.0.0.1:8080/api/v1/purchases -H "Content-Type: application/json" -H "X-Api-Key: CHANGE_ME" -d "{\"reference\":\"API-000001\",\"amount\":\"189.90\",\"discount\":\"10.00\",\"purchased_at\":\"2026-12-11T15:30:00Z\",\"customer\":{\"name\":\"Ana Souza\",\"email\":\"ana.souza@example.com\",\"cpf\":\"52998224725\"},\"items\":[{\"name\":\"Caderno universitário 200 folhas\",\"quantity\":1,\"unit_price\":\"189.90\"}]}"
```

Sessão, API Key e HMAC **não** se substituem. `POST /api/v1/purchases` devolve CPF completo; GET mascara o CPF.

## Regras financeiras

- Moeda: BRL. Valores JSON: strings decimais não negativas, até duas casas, sem notação científica.
- Persistência com `bcadd(..., 2)`. A API **não** recalcula o líquido a partir dos itens; `amount` e `discount` são os informados.
- Filtros `Y-m-d` em `America/Sao_Paulo`. Instantes em UTC (ISO-8601).
- Pedidos WooCommerce fora de BRL são rejeitados. Estornos, cancelamentos e exclusão de compras não são processados.

## Testes

```powershell
docker compose -f compose.yaml config --quiet
docker compose exec -e APP_DEBUG=1 -e APP_ENV=test backend php bin/console doctrine:database:create --if-not-exists --env=test
docker compose exec -e APP_DEBUG=1 -e APP_ENV=test backend php bin/console doctrine:migrations:migrate --no-interaction --env=test
docker compose exec -e APP_DEBUG=1 -e APP_ENV=test backend php bin/console doctrine:schema:validate --env=test
docker compose exec -e APP_DEBUG=1 -e APP_ENV=test backend vendor/bin/phpunit
docker compose exec backend vendor/bin/phpstan analyse --level=8
docker compose exec backend vendor/bin/php-cs-fixer fix --dry-run --diff --config=.php-cs-fixer.dist.php
docker compose exec frontend npm ci
docker compose exec frontend npm run lint
docker compose exec frontend npm test
docker compose exec frontend npm run build
```

PHPUnit local: 113 testes. Vitest: 36. A suíte de teste do backend **não** usa o banco de desenvolvimento.

## Segurança e limitações

- Consultas GET comerciais exigem `ROLE_USER`. Fora do Compose local, publique em HTTPS (`cookie_secure: auto`). HSTS só no proxy HTTPS; o Compose HTTP não envia HSTS.
- Cabeçalhos: CSP, `nosniff`, `DENY`, `Referrer-Policy`, `Permissions-Policy`. No Vite, `script-src` inclui `'unsafe-inline'` e `'unsafe-eval'` **somente em desenvolvimento** (preamble HMR). Build estático não usa `'unsafe-eval'`.
- Não coloque chaves no frontend. Não versione `.env`, `.env.local`, dumps nem credenciais.

**CVEs residuais (imagens de SO, sem patch de distro aplicável ao runtime):** zlib `CVE-2023-45853` (`will_not_fix`); sqlite `CVE-2025-7458` (a aplicação usa PostgreSQL); libxml2 `CVE-2026-6653`; `linux-libc-dev` `CVE-2026-143060` (headers; ksmbd ausente); gosu/Go `CVE-2025-68121` (gosu não serve TLS). Nginx da stack: `1.30.9-alpine` (`sha256:83cc137be6094da4a311e2882a048eb15d463ff06250f4c05dd611d27468bdce`) com `apk upgrade`. A auditoria de imagens **não** está verde.

**CI remota:** `.github/workflows/ci.yml` usa só `workflow_dispatch`. A execução no GitHub Actions **não foi afirmada**. Quando a conta permitir, acrescente `push` em `main` e `pull_request`.

Não há screenshots versionados neste repositório.
