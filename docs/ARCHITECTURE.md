# Nile Health — System Architecture

## 1. High-Level Request Flow

```text
Browser
   |
   v
Nginx (127.0.0.1:8080)
   |
   |---- / (React 19 / Vite 8 static build + React Router DOM 7 history fallback)
   |
   |---- /api/v1/*
              |
              v
           PHP-FPM (PHP 8.4)
              |
              v
           Laravel 13 (API-only, REST / JSON)
              |
              v
           MySQL 8.4 LTS (InnoDB, utf8mb4, strict SQL)
```

## 2. Logical Separation

- **`frontend/`**: Standalone React 19 SPA compiled by Vite 8 into static assets (`frontend/dist`). Uses React Router DOM 7 with route-based code splitting (`React.lazy`) and a typed API client (`src/services/apiClient.ts`). Never connects directly to MySQL or phpMyAdmin.
- **`backend/`**: Laravel 13 API-only application serving `/api/v1/*`. Blade is not used as an application frontend. All persistence uses Laravel Eloquent and PDO MySQL against MySQL 8.4 LTS.
- **`deployment/`**: Nginx configuration (`deployment/nginx/default.conf`), PHP-FPM pool (`deployment/php-fpm/www.conf`), Dockerfiles, and MySQL 8.4 strict configuration.

## 3. Core Architectural Principles

1. **Arabic-First & Low-Bandwidth:** Default locale is `ar` (`dir="rtl"`), with `en` (`dir="ltr"`) toggle. No external CDN fonts; local `@font-face` strategy with system Arabic fallback.
2. **Two Login Roles Only:** `SYSTEM_ADMIN` and `MINISTRY_USER`. Clinical staff (doctors, pharmacists, nurses, technicians) are database records (Phase 2), never authentication accounts.
3. **No Patient EMR in V1:** No patient profiles, unique patient IDs, prescriptions, or individual test results.
4. **Public vs. Internal Separation:** Citizens access `/` and `/facilities` without login. Internal operational data and audit logs remain strictly private.
5. **No GIS in V1:** Geographical mapping is excluded from Version 1.
