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
