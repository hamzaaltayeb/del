# Nile Health — Implementation Plan (Phases 1–6)

## Phase 1 — Core Foundation (Current Scope)
- Project architecture, Git initialization (`feat/phase-1-foundation-php-mysql`), Docker Compose.
- React 19 + Vite 8 + React Router DOM 7 + TypeScript strict frontend with Arabic RTL / English LTR.
- Laravel 13 API-only backend (`/api/v1`) with MySQL 8.4 LTS.
- JWT `HS256`, MySQL-backed refresh sessions with rotation & reuse detection, Argon2id, RBAC (`SYSTEM_ADMIN`, `MINISTRY_USER`), `app:create-admin`, append-only `audit_logs`, least-privilege MySQL grants.
- Reference catalogs: 9 provisional localities, 15 fixed hospital departments, statistical indicators, diagnostic tests, medicines.
- Public homepage (`/`), basic public directory shell (`/facilities`), `/login`, `/dashboard`, `/profile`.
- Nginx + PHP-FPM configuration, local-only phpMyAdmin (`127.0.0.1:8081`).
- Backend, frontend, and database tests + documentation.

## Phase 2 — Facilities, Departments & Staff (Not Implemented)
- Health facilities & hospitals, hospital-specific instances of the 15 departments, clinical staff records & assignments (no login accounts), equipment records & private image uploads, department needs, publication/archival workflows.

## Phase 3 — Specialized Health Modules (Not Implemented)
- Pharmacies, medicine availability, central warehouses, batch/expiry tracking, laboratories, diagnostic test workflows, oxygen plants and equipment.

## Phase 4 — Statistics Engine (Not Implemented)
- Aggregated operational statistics, reporting periods, facility/department statistics, validation, double-counting prevention (`PRIMARY_TOTAL` / `SUBSET_BREAKDOWN`), reports & statistics APIs.

## Phase 5 — Public Citizen Portal (Not Implemented)
- Full public facility directory, public service discovery, published facility info, public medicine availability, citizen discrepancy reporting, public search and filtering.

## Phase 6 — Ministry Dashboard and Final Hardening (Not Implemented)
- Ministry operational dashboard, exports, administrative workflows, backup/restore, final security review, performance testing, staging & production deployment.
