# Nile Health — Phase 1 API Documentation (`/api/v1`)

All endpoints return JSON in a standardized envelope:

```json
{
  "success": true,
  "data": {}
}
```

Error responses:

```json
{
  "success": false,
  "data": null,
  "error": {
    "code": "ERROR_CODE",
    "message": "Human-readable message",
    "details": {}
  }
}
```

---

## 1. Health Check

### `GET /api/v1/health`
- **Access:** Public (rate limited: 60/min)
- **Response (`200` / `503`):** Returns API and MySQL database connectivity status.

---

## 2. Authentication Endpoints

### `POST /api/v1/auth/login`
- **Access:** Public (rate limited: 10/min; CSRF/Origin check)
- **Headers:** `X-Requested-With: XMLHttpRequest`
- **Body:** `{ "email": "string", "password": "string (min 12)" }`
- **Response (`200`):** Returns short-lived `access_token` (JWT `HS256`), `expires_in`, `csrf_token`, `user`, and sets `nh_refresh_token` (`HttpOnly`, `SameSite=Lax`, path `/api/v1/auth`).

### `POST /api/v1/auth/refresh`
- **Access:** Cookie `nh_refresh_token` (rate limited: 30/min; CSRF/Origin check)
- **Behavior:** Validates and rotates the opaque refresh token. Reuse of an already-revoked refresh token revokes the entire session family for that user and logs `AUTH_REFRESH_REUSE_DETECTED`.

### `POST /api/v1/auth/logout`
- **Access:** Authenticated (`Authorization: Bearer <jwt>`) + CSRF/Origin check
- **Behavior:** Revokes the active session, clears `nh_refresh_token` cookie, and logs `AUTH_LOGOUT`.

### `GET /api/v1/auth/me`
- **Access:** Authenticated (`Authorization: Bearer <jwt>`)
- **Response (`200`):** Returns current `UserAccount` record from MySQL.

---

## 3. Public Reference Catalog Endpoints

All reference endpoints are public read-only (`is_published = true`) and rate limited (120/min):
- `GET /api/v1/reference/localities` — Returns the 9 provisional localities.
- `GET /api/v1/reference/departments` — Returns the 15 fixed hospital departments.
- `GET /api/v1/reference/indicators` — Returns the statistical indicator catalog.
- `GET /api/v1/reference/diagnostic-tests` — Returns the diagnostic test catalog.
- `GET /api/v1/reference/medicines` — Returns the medicine reference catalog.

---

## 4. Administration Endpoints

### `GET /api/v1/admin/audit-logs`
- **Access:** Authenticated + `SYSTEM_ADMIN` role (`403 FORBIDDEN` for `MINISTRY_USER`, `401 UNAUTHENTICATED` otherwise).
- **Query:** `per_page` (1–100, default 25), `page`.
- **Response (`200`):** Paginated append-only audit log entries.


---

## 5. Phase 2 Public Facility Endpoints

All public facility endpoints require **no authentication**, are rate limited (`120/min`), only return `PUBLISHED` facilities, and strip internal contacts, internal notes, private images, equipment quantities, and user tracking fields.

- `GET /api/v1/public/facilities` — Paginated list of published facilities. Supports `search`, `locality_id`, `facility_type`, `operational_status`, `page`, `per_page`.
- `GET /api/v1/public/facilities/{facility}` — Published facility detail including active public departments (`is_active = true`, `is_public_visible = true`) and `PUBLIC` images.
- `GET /api/v1/public/facilities/{facility}/images/{image}` — Streams a `PUBLIC` image belonging to a `PUBLISHED` facility. Returns `404` for `PRIVATE` images or unpublished facilities.

---

## 6. Phase 2 Authenticated Management Endpoints (`jwt.auth`, `120/min`)

All nested facility routes use Laravel `scopeBindings()` so cross-facility IDOR attempts return `404` before validation. `DELETE` operations are restricted to `SYSTEM_ADMIN` via Laravel Policies (`403 FORBIDDEN` for `MINISTRY_USER`).

### Health Facilities
- `GET /api/v1/facilities` — Paginated list with filters (`search`, `locality_id`, `facility_type`, `publication_status`, `operational_status`).
- `POST /api/v1/facilities` — Create facility (`DRAFT` by default).
- `GET /api/v1/facilities/{facility}` — Full facility details with counts.
- `PUT|PATCH /api/v1/facilities/{facility}` — Update facility.
- `POST /api/v1/facilities/{facility}/publish` — Publish facility (`PUBLISHED`).
- `POST /api/v1/facilities/{facility}/archive` — Archive facility (`ARCHIVED`) with optional `archive_reason`.
- `DELETE /api/v1/facilities/{facility}` — Delete facility (`SYSTEM_ADMIN` only).

### Facility Departments (Fixed 15-Department Catalog)
- `GET /api/v1/facilities/{facility}/departments` — List facility departments.
- `POST /api/v1/facilities/{facility}/departments` — Activate a department from the 15-department catalog.
- `PUT|PATCH /api/v1/facilities/{facility}/departments/{facilityDepartment}` — Update department status/capacity/visibility.
- `DELETE /api/v1/facilities/{facility}/departments/{facilityDepartment}` — Remove department (`SYSTEM_ADMIN` only).

### Facility Equipment
- `GET /api/v1/facilities/{facility}/equipment` — Paginated list (`search`, `category`, `condition_status`).
- `POST /api/v1/facilities/{facility}/equipment` — Create equipment record (`quantity_functional <= quantity_total`).
- `PUT|PATCH /api/v1/facilities/{facility}/equipment/{equipment}` — Update equipment.
- `DELETE /api/v1/facilities/{facility}/equipment/{equipment}` — Delete equipment (`SYSTEM_ADMIN` only).

### Facility Images (Multipart Upload + Private Disk Storage)
- `GET /api/v1/facilities/{facility}/images` — List facility images (metadata + authenticated file endpoint).
- `POST /api/v1/facilities/{facility}/images` — Upload image (`multipart/form-data`, max `2048 KB`, magic-byte validated JPEG/PNG/WebP).
- `GET /api/v1/facilities/{facility}/images/{image}/file` — Stream image bytes to authenticated users.
- `PUT|PATCH /api/v1/facilities/{facility}/images/{image}` — Update image metadata (`visibility`, `image_type`, `caption_ar`, `caption_en`, `is_primary`).
- `POST /api/v1/facilities/{facility}/images/{image}/replace` — Replace image file atomically.
- `DELETE /api/v1/facilities/{facility}/images/{image}` — Delete image record and stored file (`SYSTEM_ADMIN` only).

### Facility Needs
- `GET /api/v1/facilities/{facility}/needs` — Paginated list (`search`, `category`, `priority`, `status`).
- `POST /api/v1/facilities/{facility}/needs` — Record facility need.
- `PUT|PATCH /api/v1/facilities/{facility}/needs/{need}` — Update need.
- `DELETE /api/v1/facilities/{facility}/needs/{need}` — Delete need (`SYSTEM_ADMIN` only).

### Workforce & Staff Assignments (Database Records Only — No Login Accounts)
- `GET /api/v1/staff` — Paginated staff list (`search`, `cadre_category`, `employment_status`, `facility_id`).
- `POST /api/v1/staff` — Create staff member.
- `GET /api/v1/staff/{staffMember}` — Staff detail with assignment history.
- `PUT|PATCH /api/v1/staff/{staffMember}` — Update staff member.
- `DELETE /api/v1/staff/{staffMember}` — Delete staff member (`SYSTEM_ADMIN` only).
- `GET /api/v1/staff-assignments` — Paginated assignment list (`staff_member_id`, `facility_id`, `status`, `is_current`).
- `POST /api/v1/staff-assignments` — Create assignment (validates department belongs to the same facility).
- `PUT|PATCH /api/v1/staff-assignments/{staffAssignment}` — Update assignment.
- `POST /api/v1/staff-assignments/{staffAssignment}/end` — End current assignment while preserving historical record.
