# Nile Health — Phase 1 Database Schema (MySQL 8.4 LTS)

- **Engine:** InnoDB
- **Charset / Collation:** `utf8mb4` / `utf8mb4_unicode_ci`
- **SQL Mode:** `ONLY_FULL_GROUP_BY,STRICT_TRANS_TABLES,NO_ZERO_IN_DATE,NO_ZERO_DATE,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION`
- **Authoritative History:** Laravel migrations in `backend/database/migrations/`

---

## Phase 1 Tables

### 1. `user_accounts`
Stores administrative and Ministry login accounts only.
- `id` (BIGINT UNSIGNED PK)
- `full_name` (VARCHAR 150)
- `email` (VARCHAR 190, UNIQUE)
- `password_hash` (VARCHAR 255 — Argon2id)
- `role` (VARCHAR 30, CHECK `role IN ('SYSTEM_ADMIN', 'MINISTRY_USER')`)
- `is_active` (BOOLEAN, default `true`, INDEX)
- `last_login_at` (TIMESTAMP NULL)
- `created_at`, `updated_at`
- Composite index: `idx_user_accounts_role_active (role, is_active)`

### 2. `auth_sessions`
Stores revocable, rotatable refresh sessions.
- `id` (BIGINT UNSIGNED PK)
- `session_uuid` (CHAR 36, UNIQUE)
- `user_account_id` (BIGINT UNSIGNED, FK -> `user_accounts.id` ON DELETE CASCADE)
- `refresh_token_hash` (CHAR 64, UNIQUE — SHA-256 hex digest of opaque refresh token)
- `csrf_token_hash` (CHAR 64)
- `jti` (CHAR 36, INDEX — current access JWT ID)
- `user_agent` (VARCHAR 512 NULL)
- `ip_address` (VARCHAR 45 NULL)
- `expires_at` (TIMESTAMP, INDEX)
- `revoked_at` (TIMESTAMP NULL, INDEX)
- `revoked_reason` (VARCHAR 100 NULL)
- `replaced_by_session_id` (BIGINT UNSIGNED NULL, FK -> `auth_sessions.id` ON DELETE SET NULL)
- `created_at`, `updated_at`

### 3. `audit_logs`
Append-only security and administrative audit trail.
- `id` (BIGINT UNSIGNED PK)
- `actor_user_id` (BIGINT UNSIGNED NULL, FK -> `user_accounts.id` ON DELETE SET NULL)
- `event_type` (VARCHAR 80, INDEX)
- `target_type` (VARCHAR 80 NULL)
- `target_id` (VARCHAR 64 NULL)
- `ip_address` (VARCHAR 45 NULL)
- `user_agent` (VARCHAR 512 NULL)
- `metadata` (JSON NULL — sanitized; never stores credentials or tokens)
- `created_at` (TIMESTAMP, INDEX)

### 4. `localities`
Reference catalog of the **9 provisional localities** of White Nile State (`is_provisional = true` pending formal Ministry ratification).
- `id`, `code` (UNIQUE), `name_ar`, `name_en`, `is_provisional`, `is_published`, `sort_order`, `created_at`, `updated_at`

### 5. `department_catalog`
Reference catalog of the **15 mandatory fixed hospital departments** (including separate `ENT` and `DERMATOLOGY`).
- `id`, `code` (UNIQUE), `name_ar`, `name_en`, `sort_order` (UNIQUE), `is_published`, `created_at`, `updated_at`

### 6. `statistical_indicators`
Reference catalog of aggregate operational indicators preserving double-counting prevention (`PRIMARY_TOTAL`, `SUBSET_BREAKDOWN`) and reporting levels (`FACILITY_ONLY`, `DEPARTMENT_ONLY`, `BOTH_PERMITTED`) with CHECK constraints.
- `id`, `code` (UNIQUE), `name_ar`, `name_en`, `aggregation_role`, `reporting_level`, `parent_indicator_id` (self-FK), `unit`, `is_published`, `sort_order`, `created_at`, `updated_at`

### 7. `diagnostic_test_catalog`
Reference catalog of laboratory, radiology, and ultrasound tests.
- `id`, `code` (UNIQUE), `name_ar`, `name_en`, `category` (INDEX), `is_published`, `created_at`, `updated_at`

### 8. `medicine_catalog`
Reference catalog of essential medicines (no stock quantities in Phase 1).
- `id`, `code` (UNIQUE), `generic_name_ar`, `generic_name_en`, `dosage_form`, `strength`, `is_published`, `created_at`, `updated_at`
