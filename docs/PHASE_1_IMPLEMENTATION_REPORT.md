# Nile Health — Phase 1 Implementation Report

**Project:** Nile Health — White Nile State Health Facilities Management System (`صحة النيل`)  
**Phase:** Phase 1 — Core Foundation Only  
**Git Branch:** `feat/phase-1-foundation-php-mysql`  
**Report Date:** 2026-11-27

---

## 1. Executive Summary

Phase 1 establishes a completely clean, standalone foundation for Nile Health inside the workspace root with zero files, configuration, or Git history imported from any previous implementation. The repository implements an Arabic-first (RTL) and English (LTR) React 19 SPA backed by a Laravel 13 API-only REST/JSON application, MySQL 8.4 LTS storage, JWT `HS256` authentication with rotatable MySQL-backed refresh sessions, RBAC restricted strictly to `SYSTEM_ADMIN` and `MINISTRY_USER`, append-only audit logging with MySQL least-privilege enforcement, Nginx + PHP-FPM deployment configuration, local-only phpMyAdmin, and seeded reference catalogs.

No Phase 2–6 domain features (facilities, clinical staff records, department instances, pharmacy stock, laboratories, full statistics submission, or public discrepancy workflows), no patient EMR, and no GIS modules were implemented.

---

## 2. Project Directory Structure

```text
.
├── backend/                     # Laravel 13 API-only application (/api/v1)
│   ├── app/
│   │   ├── Console/Commands/    # CreateAdminCommand, ConfigureDbPrivilegesCommand
│   │   ├── Http/
│   │   │   ├── Controllers/Api/V1/  # HealthController, AuthController, ReferenceController, AdminAuditController
│   │   │   └── Middleware/      # JwtAuthenticate, RequireRole, VerifyCsrfOrOrigin
│   │   ├── Models/              # UserAccount, AuthSession, AuditLog, Locality, DepartmentCatalog,
│   │   │                        # StatisticalIndicator, DiagnosticTestCatalog, MedicineCatalog
│   │   └── Services/            # JwtService, AuthSessionService, AuditLogger
│   ├── bootstrap/               # Application bootstrap, custom middleware aliases & JSON exception handlers
│   ├── config/                  # jwt.php & standard Laravel configuration
│   ├── database/
│   │   ├── migrations/          # 10 version-controlled InnoDB/utf8mb4 schema migrations
│   │   └── seeders/             # DatabaseSeeder + 5 idempotent reference catalog seeders
│   ├── routes/                  # api.php (/api/v1), web.php (API-only status JSON)
│   ├── tests/                   # AuthSecurityTest, ReferenceCatalogAndDbTest, ExampleTest
│   ├── composer.json
│   ├── composer.lock
│   └── phpunit.xml              # Configured for MySQL 8.4 testing database (`nile_health_test`)
├── frontend/                    # React 19 + Vite 8 + React Router DOM 7 + TypeScript strict SPA
│   ├── src/
│   │   ├── app/                 # App.tsx
│   │   ├── components/          # ErrorBoundary, LoadingState, ProtectedRoute
│   │   ├── contexts/            # I18nContext (ar RTL / en LTR), AuthContext (in-memory tokens)
│   │   ├── features/            # home/, facilities/, auth/ (LoginPage), dashboard/, profile/
│   │   ├── i18n/                # translations.ts (Arabic + English dictionaries)
│   │   ├── layouts/             # MainLayout.tsx
│   │   ├── routes/              # AppRoutes.tsx (lazy-loaded routes)
│   │   ├── services/            # apiClient.ts, authService.ts, referenceService.ts
│   │   ├── styles/              # main.css (local font strategy + RTL/LTR layout)
│   │   ├── test/                # Vitest setup & App.test.tsx
│   │   └── types/               # api.ts
│   ├── index.html               # Default lang="ar" dir="rtl"
│   ├── package.json
│   ├── package-lock.json
│   ├── tsconfig.app.json        # strict: true
│   ├── vite.config.ts
│   └── vitest.config.ts
├── deployment/
│   ├── docker/
│   │   ├── mysql/               # my.cnf (InnoDB, utf8mb4, strict SQL), init/01-privileges.sql
│   │   └── php-fpm/             # Dockerfile (PHP 8.4-fpm-alpine + extensions)
│   ├── nginx/                   # default.conf (SPA fallback, /api/v1 PHP-FPM proxy, security headers)
│   └── php-fpm/                 # www.conf (pool tuning & limits)
├── docs/                        # Architecture, Schema, API, Security, Plan, Progress, Hosting, Phase 1 Report
├── docker-compose.yml
├── .env.example
├── .gitignore
└── README.md
```

---

## 3. Verified Technology Versions & PHP Extensions

### Verified Versions

| Layer | Component | Verified Version |
|---|---|---|
| **Frontend** | Node.js | `v24.22.3` |
| **Frontend** | npm | `11.19.1` |
| **Frontend** | React & React DOM | `19.3.1` |
| **Frontend** | Vite | `8.3.8` |
| **Frontend** | React Router DOM | `7.18.7` |
| **Frontend** | TypeScript | `5.9.3` (strict mode enabled) |
| **Frontend** | Vitest | `3.2.7` |
| **Backend** | PHP (host CLI) | `8.4.27` |
| **Backend** | Composer | `2.8.8` |
| **Backend** | Laravel Framework | `13.44.1` |
| **Backend** | `firebase/php-jwt` | `7.2.2` |
| **Backend** | PHPUnit | `12.5.45` |
| **Database** | MySQL (`public.ecr.aws/docker/library/mysql:8.4`) | `8.4.13` |
| **DB Admin** | phpMyAdmin (`phpmyadmin:5.2-apache`) | `5.2` (bound to `127.0.0.1:8081`) |
| **Web Server** | Nginx (`public.ecr.aws/docker/library/nginx:1.27-alpine`) | `1.27-alpine` |

### PHP Extensions Required

- **Required/Recommended for Laravel 13 + Nile Health:** `pdo_mysql`, `mysqli`, `openssl`, `mbstring`, `intl`, `bcmath`, `ctype`, `fileinfo`, `json`, `tokenizer`, `xml`, `zip`, `sodium`, `pcntl`, `Zend OPcache`.
- **Host CLI observation:** Host PHP `8.4.27` has `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `iconv`, `intl`, `json`, `mbstring`, `mysqli`, `openssl`, `pcntl`, `pdo_mysql`, `sodium`, `tokenizer`, `xml`, `Zend OPcache`, `zip`, and `zlib` enabled; `bcmath` is omitted on host CLI but explicitly installed inside `deployment/docker/php-fpm/Dockerfile`.

---

## 4. Database Schema, Migrations & Seeders

All database objects use **MySQL 8.4 LTS**, **InnoDB**, `utf8mb4` / `utf8mb4_unicode_ci`, and strict SQL mode (`ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`). Authoritative definitions reside in `backend/database/migrations/`:

1. `0001_01_01_000000_create_user_accounts_table.php`: `user_accounts` with unique `email`, `password_hash`, `role` (`CHECK (role IN ('SYSTEM_ADMIN', 'MINISTRY_USER'))`), `is_active`, `last_login_at`, and `idx_user_accounts_role_active`.
2. `0001_01_01_000001_create_cache_table.php` & `0001_01_01_000002_create_jobs_table.php`: Laravel database cache & queue tables.
3. `2026_11_25_000001_create_auth_sessions_table.php`: `auth_sessions` with unique `session_uuid`, FK `user_account_id`, unique SHA-256 `refresh_token_hash`, `csrf_token_hash`, indexed `jti`, `expires_at`, `revoked_at`, `revoked_reason`, and self-FK `replaced_by_session_id`.
4. `2026_11_25_000002_create_audit_logs_table.php`: append-only `audit_logs` with nullable FK `actor_user_id`, `event_type`, `target_type`, `target_id`, `ip_address`, `user_agent`, sanitized JSON `metadata`, and `created_at`.
5. `2026_11_25_000003_create_localities_table.php`: `localities` (`is_provisional` flag preserved).
6. `2026_11_25_000004_create_department_catalog_table.php`: `department_catalog` (`sort_order` unique).
7. `2026_11_25_000005_create_statistical_indicators_table.php`: `statistical_indicators` with `CHECK` constraints on `aggregation_role` (`PRIMARY_TOTAL`, `SUBSET_BREAKDOWN`) and `reporting_level` (`FACILITY_ONLY`, `DEPARTMENT_ONLY`, `BOTH_PERMITTED`) plus self-FK `parent_indicator_id`.
8. `2026_11_25_000006_create_diagnostic_test_catalog_table.php`: `diagnostic_test_catalog`.
9. `2026_11_25_000007_create_medicine_catalog_table.php`: `medicine_catalog` (reference metadata only; zero stock/batch tables in Phase 1).

### Seeded Reference Catalog Counts

All seeders in `backend/database/seeders/` use `updateOrCreate` for idempotency:
- `LocalitySeeder`: **9 provisional localities** (`KOSTI`, `RABAK`, `AD_DUEIM`, `AL_QUTAYNAH`, `AL_JABALAYN`, `UM_RIMTA`, `TENDELTI`, `GULI`, `AS_SALAM`, all `is_provisional = true`).
- `DepartmentCatalogSeeder`: **15 fixed hospital departments** with `ENT` (sort_order 7) and `DERMATOLOGY` (sort_order 8) strictly separate.
- `StatisticalIndicatorSeeder`: **16 operational indicators** preserving double-counting prevention (`PRIMARY_TOTAL` vs `SUBSET_BREAKDOWN`) and reporting levels (`FACILITY_ONLY`, `DEPARTMENT_ONLY`, `BOTH_PERMITTED`).
- `DiagnosticTestCatalogSeeder`: **8 diagnostic tests** (`LABORATORY`, `RADIOLOGY`, `ULTRASOUND`).
- `MedicineCatalogSeeder`: **6 essential medicines** (generic Arabic/English names, dosage form, strength).

---

## 5. Authentication & Security Architecture

- **JWT Access Tokens (`JwtService`):** Signed using `firebase/php-jwt` (`7.2.2`) with `HS256` and backend-only `JWT_SECRET` (minimum 256 bits). `JwtService::decodeAndValidate` strictly verifies the decoded header (`alg === 'HS256'`), rejecting `alg: none` and algorithm confusion, alongside `iss`, `aud`, `exp`, `nbf`, `iat` (leeway 5s), `jti`, `sub`, and `sid`.
- **Server-Side Session Check (`JwtAuthenticate`):** Every protected request verifies the active `auth_sessions` row (`session_uuid`, `jti`, non-revoked, non-expired) and active `user_accounts` row (`is_active`, permitted role).
- **Refresh Token Lifecycle (`AuthSessionService`):**
  - 256-bit cryptographically random opaque token (`bin2hex(random_bytes(32))`); only its SHA-256 digest is stored in MySQL `auth_sessions`.
  - Delivered exclusively via an `HttpOnly`, `SameSite=Lax` cookie (`nh_refresh_token`) scoped to `/api/v1/auth` (with configurable `COOKIE_SECURE=true` for HTTPS).
  - Access JWT and CSRF token live strictly in React application memory (`src/services/apiClient.ts`); zero tokens are stored in `localStorage`, `sessionStorage`, or `IndexedDB`.
  - **Rotation & Reuse Detection:** Every `POST /api/v1/auth/refresh` revokes the used row (`revoked_reason = 'rotated'`) and issues a fresh session linked via `replaced_by_session_id`. Re-presenting a revoked token revokes all active sessions for that user (`revoked_reason = 'refresh_token_reuse_detected'`), logs `AUTH_REFRESH_REUSE_DETECTED`, commits the transaction cleanly before raising `AuthenticationException`, and returns `401`.
- **Passwords & Admin Bootstrap (`CreateAdminCommand`):** Uses `PASSWORD_ARGON2ID` (with `PASSWORD_DEFAULT` fallback). `php artisan app:create-admin` uses hidden input (`$this->secret`), enforces >=12 characters with upper/lower/digit/symbol, blocks duplicate `SYSTEM_ADMIN` bootstrapping, and audits creation.
- **RBAC & Account Scope:** Only `SYSTEM_ADMIN` and `MINISTRY_USER` roles exist. Clinical staff are database records in later phases and never have login accounts. No patient EMR tables exist.
- **CSRF / Origin Protection (`VerifyCsrfOrOrigin`):** Enforces allowed `Origin` against `jwt.allowed_origins` when present and requires `X-Requested-With: XMLHttpRequest` or `X-CSRF-Token` on cookie-bearing auth state transitions.
- **Append-Only Audit Logging & Least Privilege:** `AuditLogger` strips forbidden keys (`password`, `token`, `access_token`, `refresh_token`, `jwt`, `secret`, `authorization`, `cookie`); `AuditLog` throws `LogicException` on `updating`/`deleting`; `php artisan app:configure-db-privileges` restricts runtime MySQL user `nile_health_app` to `SELECT, INSERT` on `audit_logs` (denying `UPDATE` and `DELETE` at the DB privilege layer).

---

## 6. REST API Surface (`/api/v1`)

All endpoints return a consistent JSON envelope (`success`, `data`, optional `meta`, or `error` with `code`, `message`, optional `details`):

- `GET /api/v1/health` — Public API & MySQL connectivity check (`60/min`).
- `POST /api/v1/auth/login` — Email/password verification, issues `HS256` JWT + `nh_refresh_token` cookie (`10/min`, CSRF/Origin).
- `POST /api/v1/auth/refresh` — Rotates refresh cookie & issues fresh access JWT (`30/min`, CSRF/Origin).
- `POST /api/v1/auth/logout` — Revokes active session, expires cookie, logs `AUTH_LOGOUT` (`jwt.auth`, CSRF/Origin).
- `GET /api/v1/auth/me` — Returns current authenticated `UserAccount` (`jwt.auth`).
- `GET /api/v1/reference/localities` — Public 9 provisional localities (`120/min`).
- `GET /api/v1/reference/departments` — Public 15 fixed departments (`120/min`).
- `GET /api/v1/reference/indicators` — Public statistical indicator catalog (`120/min`).
- `GET /api/v1/reference/diagnostic-tests` — Public diagnostic test catalog (`120/min`).
- `GET /api/v1/reference/medicines` — Public medicine reference catalog (`120/min`).
- `GET /api/v1/admin/audit-logs` — Paginated audit log feed (`jwt.auth`, `role:SYSTEM_ADMIN`).

---

## 7. Nginx, PHP-FPM & Local phpMyAdmin Configuration

- **Nginx (`deployment/nginx/default.conf`):** Serves compiled React assets (`frontend/dist`) with React Router fallback (`try_files $uri $uri/ /index.html`), proxies `/api/v1/*` internally to `location = /index.php` -> `php-fpm:9000` (`backend/public/index.php`), blocks dotfiles and backend internals (`.env`, `vendor`, `storage`, `bootstrap`, `database`, `tests`, `composer.*`, `artisan`), applies `no-store` caching on `/index.html` and `/index.php`, applies 1-year `immutable` caching on `/assets/`, and sets `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`, and `Permissions-Policy` across all served locations.
- **PHP-FPM (`deployment/php-fpm/www.conf`, `deployment/docker/php-fpm/Dockerfile`):** Dynamic worker pool (`pm.max_children = 20`), `expose_php = Off`, 256M memory limit, 2M upload/POST limit, PHP `8.4-fpm-alpine` with `bcmath`, `intl`, `mbstring`, `opcache`, `pcntl`, `pdo_mysql`, and `zip`.
- **phpMyAdmin (`docker-compose.yml`):** Bound exclusively to `127.0.0.1:8081` (`PMA_ARBITRARY=0`), connected over the internal Docker network to `mysql:3306`.

---

## 8. Executed Checks & Verification Results

1. **Frontend TypeScript Strict Check (`npm run lint`):** Passed (`tsc --noEmit`, 0 errors).
2. **Frontend Production Build (`npm run build`):** Passed (`vite v8.3.8`, 40 modules, built cleanly into `frontend/dist`).
3. **Frontend Tests (`npm test`):** **4 / 4 passed** (Vitest `3.2.7`, `App.test.tsx`):
   - Arabic RTL default + English LTR toggle on public `/`.
   - Public `/facilities` catalog shell rendering without auth (`ENT` & `Dermatology` present).
   - Protected `/dashboard` unauthenticated redirect to `/login`.
   - Login form validation and authentication verifying `credentials: 'include'` and zero storage in `localStorage`/`sessionStorage`.
4. **Backend PHPUnit Suite (`php artisan test` against MySQL 8.4 `nile_health_test`):** **15 / 15 passed (82 assertions)**.
5. **Backend Code Quality & Validation:**
   - `php -l` across `app/`, `bootstrap/`, `config/`, `database/`, `routes/`, `tests/`: 0 syntax errors.
   - `./vendor/bin/pint --test` on all custom/modified backend PHP files: passed.
   - `composer validate`: valid with zero warnings; `composer audit`: 0 security vulnerability advisories.
6. **MySQL 8.4 Schema, Seeding & Least Privilege:**
   - `php artisan migrate:status`: all 10 migrations ran cleanly.
   - Verified row counts in `nile_health`: `9` localities, `15` departments, `16` indicators, `8` diagnostic tests, `6` medicines, `0` pre-seeded users.
   - Verified `nile_health_app` grants (`SHOW GRANTS`): `SELECT, INSERT` only on `audit_logs`; direct `UPDATE` and `DELETE` fail with MySQL `ERROR 1142`.
7. **Live Docker Nginx + PHP-FPM Stack Check (verified against `http://127.0.0.1:8080` & `http://127.0.0.1:8081`):**
   - All 4 services healthy/running (`nile-health-mysql`, `nile-health-php-fpm`, `nile-health-nginx`, `nile-health-phpmyadmin`).
   - `GET /` and SPA fallback `GET /facilities` returned HTTP `200` with security headers (`X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Cache-Control: no-store`); `GET /.env` blocked (`404`).
   - `GET /api/v1/health` returned HTTP `200` (`"database":"ok"`).
   - Public reference APIs returned HTTP `200` with verified counts: `/reference/localities` (`9`), `/reference/departments` (`15`), `/reference/indicators` (`16`), `/reference/diagnostic-tests` (`8`), `/reference/medicines` (`6`).
   - Full live auth flow tested end-to-end through Nginx -> PHP-FPM -> MySQL (`POST /api/v1/auth/login` -> `GET /api/v1/auth/me` -> `GET /api/v1/admin/audit-logs` -> `POST /api/v1/auth/refresh` -> `POST /api/v1/auth/logout`, plus `401` on invalid Bearer token), then temporary smoke-test user cleaned up (`user_accounts` count returned to `0`).
   - Local phpMyAdmin (`http://127.0.0.1:8081/`) returned HTTP `200`.

---

## 9. Known Limitations & Hosting Findings

- **Hosting Compatibility (`docs/HOSTING_COMPATIBILITY.md`):** Shared/Plesk hosting (e.g., Sudani) must be verified for PHP >= 8.3 (with required extensions including `bcmath`), MySQL 8.4 LTS, separate `public` vs `dist` roots, custom Nginx routing, and SSH access for migrations and `app:create-admin`.
- **Docker Registry Access from Sudan:** Docker Hub (`docker.io`) is blocked by Amazon CloudFront HTTP 403 in Sudan; therefore `mysql`, `nginx`, `php-fpm`, and `composer` images use `public.ecr.aws/docker/library/*`, and local Docker image builds pass `DOCKER_BUILDKIT=0 COMPOSE_DOCKER_CLI_BUILD=0` to avoid BuildKit's Docker Hub helper image.
- **Database Append-Only Boundary:** MySQL privilege restriction protects against application runtime tampering (`nile_health_app`), while a DBA or schema owner account retains privilege to modify tables or run future migrations.
- **Initial Unauthenticated Refresh Probe:** On initial SPA mount without an active session cookie, `AuthContext` issues one `POST /api/v1/auth/refresh` request (receiving `401`) to silently detect whether an `HttpOnly` refresh session exists.
- **Deferred Phases:** Phases 2–6 are intentionally unimplemented and remain documented in `docs/IMPLEMENTATION_PLAN.md`.
