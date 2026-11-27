# Nile Health — White Nile State Health Facilities Management System
# صحة النيل — نظام إدارة المنشآت الصحية بولاية النيل الأبيض

A centralized health facilities management and public health information platform for **White Nile State, Sudan**, built with an Arabic-first (RTL) and English (LTR) interface, optimized for low-bandwidth environments.

---

## Approved Technology Standard (Phase 1)

| Layer | Technology |
|---|---|
| **Frontend** | React 19, Vite 8, React Router DOM 7, TypeScript (strict mode) |
| **Backend** | PHP 8.4, Laravel 13 (API-only, REST/JSON) |
| **Database** | MySQL 8.4 LTS (InnoDB, `utf8mb4`, strict SQL mode) |
| **Database Admin** | phpMyAdmin (local-only `127.0.0.1:8081` in development) |
| **Authentication** | JWT `HS256` (`firebase/php-jwt`) + MySQL-backed refresh sessions |
| **Web Server** | Nginx + PHP-FPM |

---

## Repository Structure

```text
.
├── frontend/          # React 19 + Vite 8 + React Router 7 SPA
├── backend/           # Laravel 13 API-only application (/api/v1)
├── deployment/        # Nginx, PHP-FPM, Docker, and MySQL init configs
├── docs/              # Architecture, Schema, API, Security, Hosting & Phase 1 Report
├── docker-compose.yml # Reproducible local MySQL 8.4, PHP-FPM, Nginx, phpMyAdmin
└── .env.example       # Environment variable template (no real secrets)
```

---

## Quick Start (Local Development)

1. **Configure environment files** (never commit `.env`):
   ```bash
   cp .env.example .env
   cp backend/.env.example backend/.env
   ```
   Generate a strong `APP_KEY` and a 256-bit `JWT_SECRET` (e.g., `openssl rand -base64 48`).

2. **Start MySQL 8.4 (and optional local phpMyAdmin)**:
   ```bash
   docker compose up -d mysql
   ```
   phpMyAdmin (when started with `docker compose up -d phpmyadmin`) is bound strictly to `http://127.0.0.1:8081`.

3. **Run database migrations and idempotent reference seeders**:
   ```bash
   cd backend
   php artisan migrate
   php artisan db:seed
   php artisan app:configure-db-privileges
   ```

4. **Bootstrap the initial `SYSTEM_ADMIN` account**:
   ```bash
   php artisan app:create-admin
   ```

5. **Run the frontend**:
   ```bash
   cd frontend
   npm install
   npm run dev
   ```

---

## Phase Scope

- **Phase 1 (Current):** Core Foundation — architecture, React/Vite/Router SPA, Laravel 13 API, MySQL 8.4 schema, JWT `HS256` auth & refresh rotation, RBAC (`SYSTEM_ADMIN`, `MINISTRY_USER`), append-only audit logging, reference catalogs (9 provisional localities, 15 fixed hospital departments, indicators, diagnostic tests, medicines), Arabic/English UI, Nginx + PHP-FPM, tests, and documentation.
- **Phases 2–6:** Planned and documented in [docs/IMPLEMENTATION_PLAN.md](docs/IMPLEMENTATION_PLAN.md); not yet implemented.
