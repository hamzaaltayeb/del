# Nile Health — Hosting Compatibility Checklist (Sudani / Plesk)

Confirm these requirements with the hosting provider (e.g., Sudani / Plesk) before staging or production deployment. Do **not** assume shared hosting provides root access or custom Nginx server blocks.

| Requirement | Minimum / Target | Verification Item for Hosting Provider |
|---|---|---|
| **PHP Version** | PHP >= 8.3 (8.4 or 8.5 supported) | Confirm PHP 8.3/8.4/8.5 CLI and FPM availability in Plesk. |
| **PHP Extensions** | `pdo_mysql`, `mysqli`, `openssl`, `mbstring`, `intl`, `bcmath`, `ctype`, `fileinfo`, `json`, `tokenizer`, `xml`, `zip`, `sodium` | Verify all required extensions are enabled on the domain's PHP handler. |
| **Composer** | Composer 2.x | Confirm `composer` binary is available via SSH or dependencies can be deployed via CI/CD artifact. |
| **MySQL Version** | MySQL 8.4 LTS (InnoDB, `utf8mb4`) | Confirm MySQL 8.4 (not an older 5.7/MariaDB mismatch) and `utf8mb4_unicode_ci` support. |
| **MySQL Privileges** | Separate migrator & runtime accounts | Confirm ability to create a restricted runtime DB user with `SELECT, INSERT` only on `audit_logs`. |
| **PHP-FPM & Nginx** | Nginx + PHP-FPM | Confirm Nginx is used (or reverse-proxying to PHP-FPM) and whether custom Nginx directives (`/api/v1` rewrite, SPA `try_files`, dotfile deny) are permitted in Plesk. |
| **Document Root** | Separate SPA root & Laravel `public/` | Confirm control over document root and ability to keep `backend/storage`, `backend/.env`, and `backend/vendor` outside the web-accessible root. |
| **Environment Variables** | `.env` or Plesk env vars | Confirm secure storage of `APP_KEY`, `JWT_SECRET`, and `DB_PASSWORD` outside public root. |
| **SSH Access** | SSH shell | Confirm SSH access for `php artisan migrate`, `php artisan db:seed`, and `php artisan app:create-admin`. |
| **Static Frontend** | `frontend/dist` | Confirm static asset serving with `Cache-Control` headers and SPA fallback. |
| **phpMyAdmin** | Hosting-supplied | Use the Plesk/hosting-provided phpMyAdmin over HTTPS; never expose standalone local phpMyAdmin publicly. |

---

## Observed Environment Notes (Phase 1 Verification)

- **PHP 8.4 CLI vs Container Runtime:** Local host PHP `8.4.27` passed Laravel 13 CLI, migration, seeding, and PHPUnit execution, though the host CLI package did not include `bcmath`. The reproducible `deployment/docker/php-fpm/Dockerfile` explicitly installs `bcmath`, `intl`, `mbstring`, `opcache`, `pcntl`, `pdo_mysql`, and `zip`.
- **Docker Registry Mirroring in Sudan:** Docker Hub (`docker.io`) returns HTTP 403 via Amazon CloudFront from Sudan IP ranges. Base images in `docker-compose.yml` (`mysql:8.4`, `nginx:1.27-alpine`) and `deployment/docker/php-fpm/Dockerfile` (`php:8.4-fpm-alpine`, `composer:2`) are sourced from `public.ecr.aws/docker/library/*`, and local Docker builds use `DOCKER_BUILDKIT=0 COMPOSE_DOCKER_CLI_BUILD=0` to avoid pulling `moby/buildkit` from Docker Hub.
