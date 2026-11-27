# Nile Health — Security Policy (Phase 1)

## 1. Account Roles & Identity Boundary

- Only two login roles exist: `SYSTEM_ADMIN` and `MINISTRY_USER`.
- Clinical staff (doctors, pharmacists, nurses, laboratory technicians) are database records (Phase 2), **not** authentication accounts.
- Version 1 contains **no individual patient EMR** (no patient profiles, IDs, medical histories, prescriptions, or individual test results).

## 2. Password Security

- Passwords are hashed using PHP's `PASSWORD_ARGON2ID` (with `PASSWORD_DEFAULT` fallback if Argon2id is unavailable in a given PHP build).
- Plaintext or reversible passwords are never stored or logged.
- Minimum password length: 12 characters; `app:create-admin` enforces mixed case, digits, and symbols with interactive hidden input (`$this->secret`) and duplicate bootstrap prevention.

## 3. JWT HS256 & Refresh-Session Lifecycle

- **Access JWT:** Signed with HMAC-SHA256 (`HS256`) via `firebase/php-jwt`. Short-lived (900 seconds / 15 minutes). Validated on every protected request for:
  - Exact `HS256` algorithm header (rejects `alg: none` or algorithm confusion)
  - Signature using backend-only `JWT_SECRET` (>= 256 bits)
  - `iss`, `aud`, `exp`, `nbf`, `iat`, `jti`, `sub`, `sid`
  - Active server-side `auth_sessions` row and active `user_accounts` row
- **Refresh Token:** Opaque 256-bit cryptographically random token (`bin2hex(random_bytes(32))`). Only its SHA-256 hash is stored in MySQL `auth_sessions`.
- **Browser Storage:** Access JWT is kept strictly in React application memory. Refresh token is stored in an `HttpOnly`, `SameSite=Lax` (configurable `Secure=true` under HTTPS) cookie scoped to `/api/v1/auth`. Nothing is stored in `localStorage`, `sessionStorage`, or `IndexedDB`.
- **Rotation & Reuse Detection:** Every `POST /api/v1/auth/refresh` revokes the used session and issues a new session. Presenting an already-revoked refresh token triggers `AUTH_REFRESH_REUSE_DETECTED` and revokes all active sessions for that user.

## 4. CSRF & Origin Threat Model

Because `POST /api/v1/auth/refresh` and `POST /api/v1/auth/logout` rely on an `HttpOnly` cookie:
1. `SameSite=Lax` prevents cross-site form POSTs from attaching the cookie in modern browsers.
2. `VerifyCsrfOrOrigin` middleware validates the `Origin` header against `CORS_ALLOWED_ORIGINS` when present, and requires `X-Requested-With: XMLHttpRequest` or `X-CSRF-Token`, blocking simple cross-origin HTML form submissions.

## 5. Audit Logging & Database Least Privilege

- `audit_logs` is append-only. `AuditLogger` strips sensitive keys (`password`, `token`, `access_token`, `refresh_token`, `jwt`, `secret`, `authorization`, `cookie`).
- `AuditLog` Eloquent model throws `LogicException` on `updating` and `deleting` events.
- `php artisan app:configure-db-privileges` grants the runtime MySQL user (`nile_health_app`) `SELECT, INSERT` only on `audit_logs`, denying `UPDATE` and `DELETE` at the database privilege layer.
- **Limitation:** A privileged MySQL administrator (e.g., `root` or schema owner) can still alter or drop tables; database-level append-only protection is defense-in-depth for the runtime application account, not absolute against a DBA.
