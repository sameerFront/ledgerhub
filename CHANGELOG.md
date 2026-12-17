# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Project created from the [vue-laravel-starter](https://github.com/sameerFront/vue-laravel-starter) v1.0.0 template: Sanctum SPA auth, Arabic/English with RTL, dark mode, profile, activity log, Docker Compose and CI.
- Multi-tenancy: companies with isolated data, enforced on queries, writes and queued jobs, and covered by cross-tenant tests.
- Per-company roles (Owner, Accountant, Viewer) and two demo companies.
- Sign-up creates the user's company. API to list and switch companies, and to edit the name, currency, default tax rate and logo (Owner only).
- Company switcher in the header, company settings page, and company name on the sign-up form.

### Changed
- The activity log only shows entries of the current company.
- Renamed to LedgerHub. Default ports are now 8081 (app), 8026 (Mailpit) and 3308 (MySQL), so it can run next to the starter.

### Security
- Updated Laravel, Symfony, Guzzle and the npm dependencies; `composer audit` and `npm audit` report no known vulnerabilities.

### Removed
- The shadcn-vue CLI package: the CSS the app used from it is in `frontend/src/assets/shadcn-variants.css`.
- spatie/laravel-permission: the role is a column on the company membership.
- The starter's global users admin, user-signup dashboard stats and bulk demo users. Per-company team management, an invoicing dashboard and demo companies replace them.
