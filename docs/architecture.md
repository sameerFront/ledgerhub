# Architecture

LedgerHub is a multi-tenant invoicing app: a Laravel API and a Vue 3 single-page app, served from one origin and run with Docker Compose. It starts from the [vue-laravel-starter](https://github.com/sameerFront/vue-laravel-starter) template; the tenancy, money and PDF decisions are added here as they are built. This page explains how a request moves through the stack and why each main decision was made, including what it costs.

## Request flow

```mermaid
flowchart LR
    browser["Browser<br/>(Vue 3 SPA)"]

    subgraph docker["docker compose"]
        nginx["nginx<br/>localhost:8081"]
        node["node<br/>Vite dev server"]
        app["app<br/>PHP-FPM 8.4 (Laravel)"]
        queue["queue<br/>queue:work"]
        scheduler["scheduler<br/>schedule:work"]
        mysql[("MySQL 8.4")]
        redis[("Redis<br/>sessions · cache · queue")]
        mailpit["Mailpit<br/>SMTP + UI :8026"]
    end

    browser -->|"every request"| nginx
    nginx -->|"/api, /sanctum, /up, /storage<br/>(FastCGI)"| app
    nginx -->|"everything else<br/>(proxy + HMR websocket)"| node
    app --> mysql
    app --> redis
    queue --> redis
    queue --> mysql
    queue -->|"SMTP"| mailpit
    scheduler -->|"demo:reset daily"| mysql
```

1. **Everything goes through one nginx origin** (`http://localhost:8081`). `/api`, `/sanctum`, `/up` and `/storage` go to PHP-FPM; every other path goes to the Vite dev server, which serves the SPA and hot reload.
2. **The SPA bootstraps the session.** It calls `GET /sanctum/csrf-cookie` once (the `XSRF-TOKEN` cookie), then sends JSON requests with `withCredentials` and `X-XSRF-TOKEN`. A 419 (expired CSRF token) is retried once after a new cookie; a 401 clears the auth store and the router sends the user to `/login?redirect=…`.
3. **Laravel handles the request** in this order:
   - `statefulApi()` starts the session for SPA requests and `SetLocale` negotiates `Accept-Language` (`en`/`ar`).
   - On company routes, the `tenant` middleware sets the current company (403 if you aren't a member).
   - Policies run as route middleware, so "may you do this at all?" is a 403 before validation runs.
   - Form Requests validate the payload; "is this payload allowed?" is a 422.
   - A single-purpose Action does the work and an API Resource shapes the JSON.
4. **Slow work leaves the request.** Verification and password-reset emails are queued notifications. The `queue` worker sends them to Mailpit, and the `scheduler` runs `demo:reset` every day at 03:00 when demo mode is on.

## Repository layout

| Path | What lives there |
|---|---|
| `backend/app/Actions/{Auth,Profile}` | One class per use case (`RegisterUser`, `UpdateAvatar`, …) |
| `backend/app/Http/{Controllers/Api,Requests,Resources,Middleware}` | Thin controllers, validation, JSON shape, locale/SPA middleware |
| `backend/app/Tenancy`, `backend/app/Models/Concerns/BelongsToTenant.php` | Current tenant, query scope, write guard |
| `backend/app/Enums` | `TenantRole`, `Permission`, `ActivityLogName`, `AuthActivityEvent` |
| `backend/routes/api/*.php` | One route file per feature, loaded by a glob in `routes/api.php` |
| `frontend/src/api` | The only HTTP entry point: axios instance, interceptors, typed clients |
| `frontend/src/router/modules`, `frontend/src/locales/{en,ar}` | One module per feature, so parallel work rarely touches the same file |
| `frontend/src/composables` | `useForm`, `useServerTable`, `useFormat`, `useRelativeTime`, … |
| `frontend/scripts/rtl-guard.ts` | Lint step that rejects physical-direction Tailwind classes |
| `docker/`, `docker-compose.yml` | nginx config, PHP image and entrypoint |

## Decisions

### Sanctum SPA cookies instead of JWT

**Why:**
- The SPA and the API share an origin, so Laravel's session cookie (`HttpOnly`, `SameSite=Lax`) plus CSRF protection is the simplest secure option.
- JavaScript never sees a token, so XSS can't steal one.
- Logout really ends the session on the server, and there's no refresh-token logic.

**Trade-off:**
- It only works for first-party clients on the same site.
- A mobile app or third-party integration would need Sanctum API tokens, which the package supports but this app doesn't wire up.
- Requests from origins not listed in `SANCTUM_STATEFUL_DOMAINS` get no session. `EnsureStatefulRequest` turns that into a clear 400 instead of an obscure error.

### One origin through nginx

**Why:**
- With no CORS, there are no preflight requests and no cross-site cookie settings, and the CSRF cookie just works.
- Development matches production, where the built SPA and the API are also served behind one host.

**Trade-off:**
- Everything depends on nginx routing by path prefix: a frontend route can't start with `/api` or `/sanctum`.
- Running Vite outside Docker needs a proxy setup.

### Dependencies in Docker named volumes

**Why:**
- With `vendor/` and `node_modules` on a Windows or macOS bind mount, each request took 2–6 s; in named volumes they take about 0.1 s.
- The host doesn't need PHP, Composer or Node.

**Trade-off:**
- IDEs on the host don't see `vendor/` unless you also run `composer install` locally.
- A changed lock file needs `docker compose up --build`, or a re-install inside the container.

### RTL: logical properties, a lint guard and Intl

**Why:** Arabic is a first-class locale, not an afterthought. Three layers keep it that way:
1. **Logical Tailwind utilities.** Use `ms-`/`pe-`/`start-`/`text-start`/`border-s`. `<html dir>` follows the locale, so one class works both ways. Directional icons use `rtl:rotate-180`; icons whose meaning would invert when rotated (trend arrows, sign-in doors) use `rtl:-scale-x-100`.
2. **`npm run lint:rtl` fails the build** on `ml-`, `left-`, `text-right` and the like, including behind variants such as `data-[side=left]:`. Physical classes are only allowed behind an explicit `rtl:`/`ltr:` variant.
3. **Every number and date goes through `Intl`** (`useFormat`, `useRelativeTime`). Arabic is pinned to `ar-u-nu-arab`, because plain `ar` now gives Latin digits in CLDR 48. Charts reverse their time axis in RTL and put the y-axis on the right.

**Trade-off:**
- Third-party components have to be audited when they're added (shadcn-vue components were converted by hand).
- Strings that contain digits must be formatted rather than hard-coded.
- Libraries without RTL support (ApexCharts' x-axis) need workarounds.

### Tenancy: shared tables, isolated by a fail-closed scope

Every company (tenant) shares the same tables; tenant-owned rows carry a `tenant_id`.

**How it works:**
1. `users.current_tenant_id` remembers the company a user works in. The `tenant` middleware re-checks membership on every request, then sets `CurrentTenant`. Someone who was removed from a company gets a 403 on their next request.
2. The `BelongsToTenant` trait adds a global scope to every query and fills in `tenant_id` on new rows. The middleware runs before route model binding, so another company's id is a plain **404**: the API doesn't reveal that it exists.
3. Global scopes don't cover `save()` and `delete()` on a loaded model, so the trait also refuses to write a row of another tenant.
4. Queued jobs, mails and notifications store the tenant id in their payload. The worker restores it before the job is unserialized.

**It fails closed.** A query without a current tenant throws instead of returning every company's rows. `withoutTenancy()` is the only way around it.

**Tests keep it that way:**
- An architecture test fails when a table has a `tenant_id` but its model doesn't use the trait, and when app code bypasses the scope in another way.
- `tests/Datasets/TenantOwnedResources.php` lists every tenant-owned resource. Each one is read, updated and deleted from another company, and must answer 404 and stay unchanged.

**Why not a database per tenant:** migrations, backups and connections would multiply with every customer. Shared tables scale to thousands of small companies on one database.

**Trade-off:**
- One bug can affect every company, which is why the scope throws and the tests above exist.
- The query builder (`DB::table()`) and validation rules such as `exists` skip Eloquent scopes, so they must filter by `tenant_id` themselves.

### Per-company roles with enums

**Why:**
- The same person can be Owner of one company and Viewer in another, so the role is a column on the `tenant_user` pivot, not on the user.
- `App\Enums\TenantRole` maps Owner, Accountant and Viewer to `App\Enums\Permission` cases. Each permission is a Gate, so routes and policies use Laravel's normal `can:…`. No permission tables, seeding or cache are needed, so the template's spatie/laravel-permission was removed.
- The API returns the permissions for the current company, so the SPA can hide what you can't do (`auth.can(...)`, route `meta.permission`). The server still enforces everything.

**Trade-off:**
- Roles are fixed at build time. A custom role per company would need a table.

### Actions for business logic

**Why:**
- Controllers stay thin and only translate HTTP into an Action call.
- Each Action (`RegisterUser`, `UpdateProfile`, `DeleteAvatar`, …) is a small class with one `handle()` method. It can be reused from controllers, commands and seeders, and tested without HTTP.

**Trade-off:**
- There are more files than with fat controllers or models.
- Trivial endpoints (list, show) skip Actions and use query objects or Eloquent directly, so the pattern is a convention, not a rule enforced by tooling.

### Queued auth emails

**Why:**
- Sending mail inside the request made registration take 6–8 s. The notifications now implement `ShouldQueue` and dispatch after the database transaction commits, so registration answers in under a second.
- The locale negotiated for the request is stored on the notification, because the worker has no request to read it from.

**Trade-off:**
- Email depends on a running worker. If it's down, mail waits in Redis instead of failing loudly.
- Tests and CI use the `sync` queue, so a worker-only bug (like the missing locale) needs an explicit test that runs the queued job.

### Audit log with laravel-activitylog

**Why:**
- Profile changes (name, email, verification) are logged from an allow-list of attributes, so password hashes and tokens can never leak into the log.
- Logins, logouts and failed logins go to a separate `auth` log.
- Entries belong to a company, and only its members with the `activity.view` permission see them. Entries without a company (a failed login, a sign-up) are stored but shown to nobody.

**Trade-off:**
- The log grows forever. A production app would add pruning (`activitylog:clean`) and possibly move it to its own database.

### Demo mode

**Why:**
- `APP_DEMO=true` (the default in Docker) turns on `demo:reset`, which restores the seeded state daily. Demo companies with six months of invoices are added before the first release.

**Trade-off:**
- The reset wipes the database, so the command refuses to run unless demo mode is on, and asks for confirmation in production.
- Sessions aren't flushed on reset; a stale session simply resolves to the same seeded user.

## Testing and CI

| Layer | Tooling | Gate |
|---|---|---|
| Backend | Pest 4 (feature tests against SQLite in memory), Pint, Larastan level 5 | coverage ≥ 70 % |
| Frontend | Vitest 4 + jsdom + Vue Test Utils, oxlint + ESLint, Prettier, `vue-tsc`, RTL guard | coverage ≥ 70 % |
| Repo | gitleaks secret scan | no findings |

GitHub Actions runs all three jobs on every pull request and on `main`. Pull requests are merged only when every check is green.
