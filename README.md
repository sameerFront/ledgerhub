# LedgerHub

[![CI](https://github.com/sameerFront/ledgerhub/actions/workflows/ci.yml/badge.svg)](https://github.com/sameerFront/ledgerhub/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](LICENSE)

Multi-tenant SaaS invoicing for small companies, in Arabic (RTL) and English (LTR). Each company gets an isolated workspace with its own team, customers, products, invoices, payments and reports.

> 🚧 Work in progress. See the [roadmap](#roadmap). Built on [vue-laravel-starter](https://github.com/sameerFront/vue-laravel-starter).

<!-- Screenshot / GIF of the invoice builder (AR + EN) goes here. -->

## Tech Stack

Laravel 13 · PHP 8.4 · Sanctum · Pest · Vue 3.5 · TypeScript · Vite · Pinia · vue-i18n · Tailwind CSS v4 · shadcn-vue · Vitest · MySQL 8.4 · Redis · Docker Compose · GitHub Actions

## Getting Started

Requirements: Docker with Compose v2.

```bash
git clone https://github.com/sameerFront/ledgerhub.git
cd ledgerhub
docker compose up -d --build
docker compose exec app php artisan migrate --seed
```

The first boot installs Composer and npm dependencies and creates `backend/.env` with a fresh `APP_KEY`. It takes about a minute.

The default ports differ from the starter kit's, so both stacks can run at the same time:

| URL | What |
|---|---|
| http://localhost:8081 | The app (Vite dev server with hot reload) |
| http://localhost:8081/api/health | API health check (database + Redis) |
| http://localhost:8026 | Mailpit (catches all outgoing email) |
| `localhost:3308` | MySQL (`laravel` / `secret`) |

Demo account: `owner@example.com` / `password` (also `accountant@` and `viewer@`). The owner of one demo company is a viewer in the other, so you can see roles change per company.

To change ports or database credentials, copy `.env.example` to `.env` in the project root before the first `up`.

## Running Tests

```bash
docker compose exec app composer check          # Pint, Larastan, Pest
docker compose exec node npm run lint           # oxlint, ESLint, RTL guard, Prettier
docker compose exec node npm run type-check
docker compose exec node npm run test:coverage  # Vitest
```

## Architecture

See [docs/architecture.md](docs/architecture.md). Tenancy, money and PDF decisions are documented there as each one is built.

## Roadmap

- [x] Repo from the starter template, rebranded
- [x] Tenancy foundation, with cross-tenant isolation tests first
- [ ] Team invitations with per-company roles (Owner, Accountant, Viewer)
- [ ] Customers and products
- [ ] Invoices (live totals, tax, discounts) and partial payments
- [ ] Arabic-capable PDF, queued email (Horizon), daily overdue job, audit log
- [ ] Dashboard, customer statement and sales report
- [ ] Demo companies, live deploy, v1.0.0

## License

[MIT](LICENSE)
