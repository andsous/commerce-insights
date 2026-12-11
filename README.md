# Commerce Insights

Aplicação para processamento e consulta de transações de compra, com indicadores comerciais e integração com WooCommerce.

## Tecnologias

- PHP 8.4, Symfony 7.4 LTS, Doctrine ORM/DBAL, PostgreSQL 17
- React, TypeScript, Vite, Tailwind CSS, TanStack Query, Recharts, Lucide React
- Docker Compose, Nginx
- WordPress e WooCommerce (opcional, perfil `woocommerce`)

## Pré-requisitos

- Docker Desktop
- Docker Compose v2
- Git

PHP, Composer e Node são executados nos containers.

## Configuração

```powershell
Copy-Item .env.example .env
```

Defina senhas e `APP_SECRET` no `.env` local (não versionado). As portas publicadas no host ficam em `127.0.0.1` por padrão (`PUBLISH_BIND`). Ajuste `FRONTEND_PORT`, `API_PORT` e `WORDPRESS_PORT` se 5173, 8080 e 8081 já estiverem em uso.

## Inicialização

```powershell
docker compose up --build
```

Serviços principais: `frontend`, `nginx`, `backend` e `postgres`.

## Endereços

- Frontend: `http://127.0.0.1:${FRONTEND_PORT:-5173}`
- API: `http://127.0.0.1:${API_PORT:-8080}`
- Health: `http://127.0.0.1:${API_PORT:-8080}/api/health`

O frontend encaminha `/api` para a API. A página inicial consulta `GET /api/health`.

PostgreSQL e MariaDB não são publicados no host. Webhooks WooCommerce usam a rede interna (`http://nginx/...`), não as portas do host.

## Segurança (demonstração local)

Os GET de consultas (`/api/v1/purchases`, indicadores) **não autenticam** e destinam-se ao ambiente local. Não exponha a API na rede. `POST /api/v1/purchases` exige `X-Api-Key` (`hash_equals`). Webhooks WooCommerce validam HMAC SHA-256 no corpo bruto; o ping de cadastro (`webhook_id` numérico) não processa compra.

Não coloque chaves privadas no frontend. Não use credenciais reais neste repositório.

## Integração contínua

O workflow `.github/workflows/ci.yml` dispara apenas `workflow_dispatch`. Quando o GitHub Actions estiver disponível na conta, acrescente `push` (branch `main`) e `pull_request` em `on:`.

Jobs: Backend (PostgreSQL 17 isolado, `APP_ENV=test`, banco `*_test`), Frontend e Infra. Sem secrets obrigatórios.

Comandos equivalentes locais (não usam o banco de desenvolvimento):

```powershell
docker compose -f compose.yaml config --quiet
docker compose exec backend php bin/console doctrine:database:create --if-not-exists --env=test
docker compose exec backend php bin/console doctrine:migrations:migrate --no-interaction --env=test
docker compose exec backend php bin/console doctrine:schema:validate --env=test
docker compose exec backend vendor/bin/phpunit
docker compose exec backend php bin/console cache:warmup --env=dev
docker compose exec backend vendor/bin/phpstan analyse --level=8
docker compose exec backend vendor/bin/php-cs-fixer fix --dry-run --diff --config=.php-cs-fixer.dist.php
docker compose exec frontend npm ci
docker compose exec frontend npm run lint
docker compose exec frontend npm test
docker compose exec frontend npm run build
npx --yes @redocly/cli@1.34.0 lint docs/openapi.yaml
```

A execução remota no GitHub Actions não é afirmada neste README.

## WooCommerce (opcional)

```powershell
docker compose --profile woocommerce up --build
```

A loja fica em `http://127.0.0.1:${WORDPRESS_PORT:-8081}` (WordPress 7.2.0, WooCommerce 11.3.2). O serviço `wpcli` instala o WooCommerce, configura webhooks nativos (`order.created` e `order.updated`) para `http://nginx/api/v1/webhooks/woocommerce` e ativa o plugin de CPF. Trocar a imagem Docker não atualiza sozinha os arquivos já persistidos no volume; o `install.sh` executa `wp core update` e reinstala o plugin na versão pinada.

Pedidos em `processing` ou `completed` geram a compra `WC-{orderId}`. Essa referência pressupõe uma única loja. Eventos `created` e `updated` do mesmo pedido resultam em uma única compra. O WordPress bloqueia, por padrão, requisições HTTP para endereços IP privados; no ambiente de demonstração, apenas o host `nginx` é liberado.
