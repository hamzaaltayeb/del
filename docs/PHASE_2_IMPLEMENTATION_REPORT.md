# Nile Health — Phase 2 Implementation Report

## 1. Overview

Phase 2 implements **Facilities, Departments, Workforce, Equipment, Images & Needs Management** on top of the Phase 1 Core Foundation (React 19 + Vite 8 + React Router 7 + TypeScript strict, Laravel 13 API-only, MySQL 8.4 InnoDB `utf8mb4`, JWT `HS256` + MySQL refresh-session rotation, Nginx + PHP-FPM).

---

## 2. Database Schema & Constraints

Seven new migrations were created and applied to `nile_health` (batch 2, all 17 migrations `Ran`):
1. `2026_11_27_000001_create_health_facilities_table.php` (`health_facilities`) — linked to `localities`, `CHECK (icu_beds <= total_beds)`
2. `2026_11_27_000002_create_facility_departments_table.php` (`facility_departments`) — links `health_facilities` to the fixed 15-entry `department_catalog` (`ENT` and `DERMATOLOGY` remain separate)
3. `2026_11_27_000003_create_staff_members_table.php` (`staff_members`) — workforce records without login accounts
4. `2026_11_27_000004_create_staff_assignments_table.php` (`staff_assignments`) — composite FK `(facility_department_id, facility_id)` referencing `facility_departments(id, facility_id)` to prevent cross-facility department assignments at the database level
5. `2026_11_27_000005_create_facility_equipment_table.php` (`facility_equipment`) — `CHECK (quantity_functional <= quantity_total)`
6. `2026_11_27_000006_create_facility_images_table.php` (`facility_images`) — metadata + checksum + private disk path (no binary blobs in MySQL)
7. `2026_11_27_000007_create_facility_needs_table.php` (`facility_needs`) — prioritized operational needs

---

## 3. Backend Implementation

- **Models:** `HealthFacility` (with `toPublicArray()`), `FacilityDepartment`, `StaffMember`, `StaffAssignment`, `FacilityEquipment`, `FacilityImage` (with `toPublicArray()`), `FacilityNeed`, plus `Locality::facilities()` and `DepartmentCatalog::facilityDepartments()`.
- **Authorization:** 7 Laravel Policies registered via `Gate::policy()` in `AppServiceProvider`, enforcing `SYSTEM_ADMIN` and `MINISTRY_USER` permissions (`DELETE` restricted to `SYSTEM_ADMIN`).
- **Controllers & Form Requests:** 8 controllers (`PublicFacilityController`, `FacilityController`, `FacilityDepartmentController`, `StaffMemberController`, `StaffAssignmentController`, `FacilityEquipmentController`, `FacilityImageController`, `FacilityNeedController`) and 14 Form Request classes under `App\Http\Requests\Api\V1`.
- **IDOR / BOLA Protection:** Nested facility routes use Laravel `scopeBindings()` in `routes/api.php` plus `assertBelongsToFacility()` in `Controller.php`, returning `404` when a child resource does not belong to `{facility}`.
- **Image Upload & Storage (`FacilityImageStorageService`):**
  - Magic-byte MIME inspection via `\finfo(FILEINFO_MIME_TYPE)` and structural validation via `getimagesize()` (JPEG, PNG, WebP up to 2048 KB).
  - UUID filenames, SHA-256 checksums, path-traversal prevention, and private disk storage (`facility_images` at `storage/app/private/facility-images`).
  - Orphan file cleanup on DB transaction failure.
- **Audit Logging:** All create, update, publish, archive, end-assignment, upload, replace, and delete actions are recorded in the append-only `audit_logs` table.

---

## 4. Frontend Implementation

- **Public Portal:**
  - Upgraded `FacilitiesPage.tsx` with search, locality filter, facility type filter, pagination, and published facility cards alongside the reference catalogs.
  - Added `FacilityDetailPage.tsx` displaying published facility details, active public departments, and public images.
- **Authenticated Ministry / Admin Workspace:**
  - `FacilitiesManagementPage.tsx` (filtering, pagination, publish, archive, delete)
  - `FacilityFormPage.tsx` (create & edit facilities)
  - `FacilityDetailAdminPage.tsx` (tabbed workspace: Overview, Departments, Equipment, Images, Needs)
  - `StaffListPage.tsx` & `AssignmentsPage.tsx` (workforce CRUD and historical assignment management)
  - `ProtectedImage.tsx` & `Pagination.tsx`
- **Bilingual Support:** Full Arabic (RTL default) and English (LTR) translations in `frontend/src/i18n/translations.ts`.

---

## 5. Verification Results

- **Backend PHPUnit (`docker compose exec -T php-fpm php artisan test --no-coverage`):** `21 passed (212 assertions)` against isolated MySQL 8.4 database `nile_health_test`.
- **Frontend TypeScript & Build (`npm run lint && npm run build`):** `tsc --noEmit`, `tsc -b`, and `vite build` succeeded with 0 errors.
- **Frontend Vitest (`npm test`):** `13 passed` (`src/test/App.test.tsx`: 4 passed; `src/test/Phase2.test.tsx`: 9 passed).

---

## 6. Post-Audit Remediation & Canonical Verification Workflow

### Canonical Backend Test Command
Run backend integration and unit tests strictly via:

```bash
docker compose exec -T php-fpm php artisan test --no-coverage
```

- **Isolation Guarantees:**
  - [`backend/phpunit.xml`](../backend/phpunit.xml) applies `force="true"` on `APP_ENV=testing`, `DB_CONNECTION=mysql`, `DB_HOST=mysql`, `DB_PORT=3306`, `DB_DATABASE=nile_health_test`, and `DB_USERNAME=nile_health_test_user`, overriding Docker-injected runtime environment variables (`nile_health` / `nile_health_app`).
  - [`backend/tests/TestCase.php`](../backend/tests/TestCase.php) loads `.env.testing` with mutable Dotenv semantics and executes a preflight guard (`assertIsolatedTestDatabase()`) that verifies `database.default === 'mysql'`, `database === 'nile_health_test'`, non-runtime/non-root DB user, and live MySQL `SELECT DATABASE() === 'nile_health_test'` before running any test or `RefreshDatabase` migration.
  - `nile_health_test_user` holds privileges scoped strictly to `nile_health_test.*` (`deployment/docker/mysql/init/01-privileges.sql`).

### Image Upload Dimension & Decompression-Bomb Limits
[`FacilityImageStorageService::validateAndStore()`](../backend/app/Services/FacilityImageStorageService.php) enforces the following limits on both initial upload and file replacement (`validateAndStore()` runs prior to replacing any stored file or metadata row):
- **File size:** maximum `2048` KB (`FacilityImage::MAX_FILE_SIZE_KB`).
- **Maximum width:** `4096` px (`FacilityImage::MAX_WIDTH_PX`).
- **Maximum height:** `4096` px (`FacilityImage::MAX_HEIGHT_PX`).
- **Maximum pixel count:** `12,000,000` pixels (`12 MP`, `FacilityImage::MAX_PIXELS`), checked via overflow-safe division (`$width > intdiv(MAX_PIXELS, $height)`).
- **Resource Rationale:** A 12 MP RGBA image decodes to approximately 48 MB of raw framebuffer memory (`12,000,000 * 4` bytes), leaving ample headroom inside the container's `128M` PHP `memory_limit` alongside Laravel framework overhead while comfortably accommodating standard high-resolution facility inspection photographs (typically 8–12 MP). Corrupt/truncated headers and trailing markers are rejected before disk persistence, preserving existing images when replacements fail.

### Authorization Alignment
- `FacilityDepartmentPolicy::delete` and `FacilityImagePolicy::delete` restrict HTTP `DELETE` operations strictly to `SYSTEM_ADMIN`, returning `403 FORBIDDEN` for `MINISTRY_USER` while preserving `MINISTRY_USER` permissions for adding/updating departments and uploading, retrieving, updating visibility, and replacing images. Frontend controls mirror these role restrictions cleanly.
