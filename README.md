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

Defina senhas e `APP_SECRET` no `.env` local (não versionado). Ajuste `FRONTEND_PORT`, `API_PORT` e `WORDPRESS_PORT` se as portas padrão (5173, 8080 e 8081) já estiverem em uso.

## Inicialização

```powershell
docker compose up --build
```

Serviços principais: `frontend`, `nginx`, `backend` e `postgres`.

## Endereços

- Frontend: `http://localhost:${FRONTEND_PORT:-5173}`
- API: `http://localhost:${API_PORT:-8080}`
- Health: `http://localhost:${API_PORT:-8080}/api/health`

O frontend encaminha `/api` para a API. A página inicial consulta `GET /api/health`.

PostgreSQL e MariaDB não são publicados no host.

## Testes e verificações

```powershell
docker compose exec backend vendor/bin/phpunit
docker compose exec backend vendor/bin/phpstan analyse
docker compose exec backend vendor/bin/php-cs-fixer fix --dry-run --diff
docker compose exec frontend npm run lint
docker compose exec frontend npm run build
```

## WooCommerce (opcional)

```powershell
docker compose --profile woocommerce up --build
```

A loja fica em `http://localhost:${WORDPRESS_PORT:-8081}`. O serviço `wpcli` instala o WooCommerce, configura webhooks nativos (`order.created` e `order.updated`) para `http://nginx/api/v1/webhooks/woocommerce` e ativa o plugin de CPF.

Pedidos em `processing` ou `completed` geram a compra `WC-{orderId}`. Essa referência pressupõe uma única loja. Eventos `created` e `updated` do mesmo pedido resultam em uma única compra. O WordPress bloqueia, por padrão, requisições HTTP para endereços IP privados; no ambiente de demonstração, apenas o host `nginx` é liberado.
