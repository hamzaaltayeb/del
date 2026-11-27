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


---

## Phase 2 Tables

### 9. `health_facilities`
Stores health facilities linked to `localities`.
- `id` (BIGINT UNSIGNED PK), `code` (VARCHAR 40, UNIQUE), `name_ar`, `name_en`
- `facility_type` (`TEACHING_HOSPITAL`, `GENERAL_HOSPITAL`, `SPECIALTY_HOSPITAL`, `RURAL_HOSPITAL`, `HEALTH_CENTER`, `PRIMARY_CARE_UNIT`)
- `ownership_type` (`GOVERNMENT`, `MILITARY_POLICE`, `NGO`, `PRIVATE`)
- `locality_id` (FK -> `localities.id` ON DELETE RESTRICT)
- `address_ar`, `address_en`, `public_phone`, `internal_phone`, `internal_email`
- `operational_status` (`ACTIVE`, `PARTIAL`, `SUSPENDED`, `CLOSED`), `is_emergency_24_7`
- `total_beds`, `icu_beds` (CHECK `icu_beds <= total_beds`)
- `publication_status` (`DRAFT`, `PUBLISHED`, `ARCHIVED`), `published_at`, `archived_at`, `archive_reason`, `notes`
- `created_by_user_id`, `updated_by_user_id`, `archived_by_user_id` (FKs -> `user_accounts.id` ON DELETE SET NULL)

### 10. `facility_departments`
Relational link between `health_facilities` and the fixed 15-entry `department_catalog`.
- `id` (BIGINT UNSIGNED PK), `facility_id` (FK -> `health_facilities.id` ON DELETE CASCADE), `department_catalog_id` (FK -> `department_catalog.id` ON DELETE RESTRICT)
- Unique constraint: `(facility_id, department_catalog_id)`
- Unique composite index `(id, facility_id)` for composite FK enforcement in `staff_assignments`
- `is_active`, `operational_status` (`OPERATIONAL`, `LIMITED`, `SUSPENDED`), `bed_capacity`, `service_hours`, `is_public_visible`, `notes`

### 11. `staff_members`
Healthcare workforce records (no login accounts).
- `id` (BIGINT UNSIGNED PK), `employee_code` (UNIQUE), `full_name_ar`, `full_name_en`
- `cadre_category`, `specialization_ar`, `specialization_en`, `license_number`
- `employment_type`, `employment_status`
- `primary_facility_id` (FK -> `health_facilities.id` ON DELETE SET NULL)
- `private_phone`, `private_email`, `national_id_masked`, `notes`

### 12. `staff_assignments`
Tracks current and historical staff assignments to facilities and departments.
- `id` (BIGINT UNSIGNED PK), `staff_member_id` (FK -> `staff_members.id` ON DELETE CASCADE)
- `facility_id` (FK -> `health_facilities.id` ON DELETE CASCADE)
- `facility_department_id` (NULLABLE)
- Composite FK `(facility_department_id, facility_id)` -> `facility_departments(id, facility_id)` preventing cross-facility department assignment at the DB layer
- `assignment_role_ar`, `assignment_role_en`, `start_date`, `end_date`, `is_current`, `status` (`ACTIVE`, `COMPLETED`, `TRANSFERRED`, `CANCELLED`), `notes`

### 13. `facility_equipment`
Facility and department equipment inventory (never exposed publicly).
- `id` (BIGINT UNSIGNED PK), `facility_id` (FK -> `health_facilities.id` ON DELETE CASCADE), `facility_department_id` (FK -> `facility_departments.id` ON DELETE SET NULL)
- `asset_code`, `name_ar`, `name_en`, `category`, `quantity_total`, `quantity_functional` (CHECK `quantity_functional <= quantity_total`), `condition_status`, `manufacturer`, `model_number`, `serial_number`, `last_inspected_at`, `notes`

### 14. `facility_images`
Metadata for uploaded facility images stored on the private `facility_images` disk (no binary blobs in DB).
- `id` (BIGINT UNSIGNED PK), `facility_id` (FK -> `health_facilities.id` ON DELETE CASCADE)
- `visibility` (`PUBLIC`, `PRIVATE`), `image_type`, `caption_ar`, `caption_en`, `is_primary`
- `storage_disk`, `storage_path`, `original_filename`, `mime_type`, `file_size_bytes`, `width_px`, `height_px`, `sha256_checksum`, `uploaded_by_user_id`

### 15. `facility_needs`
Facility operational needs and priorities (internal only).
- `id` (BIGINT UNSIGNED PK), `facility_id` (FK -> `health_facilities.id` ON DELETE CASCADE), `facility_department_id` (FK -> `facility_departments.id` ON DELETE SET NULL)
- `category`, `title_ar`, `title_en`, `description`, `priority` (`LOW`, `MEDIUM`, `HIGH`, `CRITICAL`), `requested_quantity`, `unit_label`, `status`, `reported_date`, `target_date`, `resolved_at`, `internal_notes`
