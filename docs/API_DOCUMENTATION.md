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

---

## Phase 3 — Specialized Operational Modules (Protected: `jwt.auth`)

Public facility endpoints (`/api/v1/public/facilities*`) do **not** expose any warehouse stock, medicine batches, reagent supplies, oxygen cylinder inventories, or movement ledgers.

### Warehouses (`WarehouseController`, `WarehousePolicy`)
- `GET /api/v1/warehouses` — List warehouses with filters (`facility_id`, `warehouse_type`, `is_active`, `q`).
- `POST /api/v1/warehouses` — Create warehouse (`CENTRAL_WAREHOUSE`, `REGIONAL_WAREHOUSE`, `FACILITY_STORE`, `PHARMACY_STORE`, `LABORATORY_STORE`, `OXYGEN_STORE`).
- `GET /api/v1/warehouses/{warehouse}` — Warehouse detail with real-time batch vs. ledger reconciliation check (`stock_reconciliation`: `batch_remaining_total`, `ledger_delta_total`, `is_consistent`).
- `PUT|PATCH /api/v1/warehouses/{warehouse}` — Update warehouse attributes/status (`name_ar`, `name_en`, `warehouse_type`, `locality_id`, `is_active`, `notes`).
- `DELETE /api/v1/warehouses/{warehouse}` — `SYSTEM_ADMIN` only (`403` for `MINISTRY_USER`, `409` if batch/transfer history exists).

### Pharmacy & Unified Inventory / FEFO (`InventoryController`, `InventoryBatchPolicy`)
- `GET /api/v1/inventory/batches` — List medicine & lab-supply batches ordered FEFO-first, with `warehouse_id`, `facility_id`, `item_type`, `expiry_status`, `low_stock_only`, and search (`q`) filters.
- `GET /api/v1/inventory/alerts` — Exact database counts (`expired`, `near_expiry`, `low_stock`, `zero_stock`) and up to 50 item-level batch records per alert category (`days`, default 90).
- `POST /api/v1/inventory/receive` — Transactional batch receipt (`RECEIPT` / `OPENING_BALANCE`) creating an immutable ledger entry + atomic audit log; validates `expiry_date >= manufacturing_date` and returns `422 DUPLICATE_BATCH` cleanly on duplicate `(warehouse, item, batch_number)` races.
- `POST /api/v1/inventory/issue-fefo` — Backend-enforced FEFO allocation across eligible non-expired batches with `lockForUpdate()`; cross-facility issues are rejected unless `allow_cross_facility_emergency=true` by `SYSTEM_ADMIN` with a documented `reason`; exceptional expired override also requires `SYSTEM_ADMIN` + documented `reason`.
- `POST /api/v1/inventory/batches/{batch}/movement` — Record `RETURN` (locked & capped by net previously issued unreturned balance), `LOSS_DAMAGE`, `EXPIRY_DISPOSAL`, or `ADJUSTMENT` (`ADJUSTMENT` restricted to `SYSTEM_ADMIN` only).
- `GET /api/v1/inventory/ledger` — Immutable stock movement ledger (filterable by `warehouse_id`, `batch_id`, `item_type`, `movement_type`, `reference_code`).
- `POST /api/v1/medicines` — Authorized extension of `medicine_catalog`.
- `GET /api/v1/lab-supplies` / `POST /api/v1/lab-supplies` — List and extend `lab_supply_catalog`.

### Warehouse Transfers (`WarehouseTransferController`)
- `GET /api/v1/warehouse-transfers` — List inter-warehouse transfers with item details.
- `POST /api/v1/warehouse-transfers` — Dispatch multi-item transfer (`distinct` `source_batch_id` items; locks source batches, deducts stock, writes `TRANSFER_OUT` ledger entries).
- `POST /api/v1/warehouse-transfers/{transfer}/confirm-receipt` — Confirm full or partial receipt with exact transfer-item coverage (rejects duplicate `transfer_item_id`, omitted items, foreign transfer items, over-receipt, missing `discrepancy_reason`, or inactive destination warehouse), creates/increments destination batch, writes `TRANSFER_IN` entries, and marks transfer `RECEIVED` or `PARTIALLY_RECEIVED`.
- `POST /api/v1/warehouse-transfers/{transfer}/cancel` — Cancel an unreceived `DISPATCHED` transfer with mandatory `reason`; atomically restores original source batch balances, writes `ADJUSTMENT` ledger entries, and marks transfer `CANCELLED`.

### Facility Laboratory Operations (`FacilityLabController`, `FacilityDiagnosticTestPolicy`)
- `GET /api/v1/facilities/{facility}/lab-tests` — List facility-configured diagnostic tests linked to Phase 2 departments/equipment and lab supplies.
- `POST /api/v1/facilities/{facility}/lab-tests` — Configure test availability using `diagnostic_test_catalog` (cross-facility equipment/departments rejected `422`).
- `PUT|PATCH /api/v1/facilities/{facility}/lab-tests/{labTest}` — Update availability status (`AVAILABLE`, `LIMITED`, `UNAVAILABLE`, `MAINTENANCE`) and department/equipment/reagent links (`is_available` kept synchronized unless explicitly supplied); cross-facility IDOR returns `404`.
- `DELETE /api/v1/facilities/{facility}/lab-tests/{labTest}` — `SYSTEM_ADMIN` only (`403` for `MINISTRY_USER`).

### Oxygen Cylinders & Lifecycle (`OxygenCylinderController`, `OxygenCylinderPolicy`)
- `GET /api/v1/oxygen-cylinders` — Paginated cylinders + summary status counts (`full`, `empty`, `in_use`, `maintenance`, `damaged`, `withdrawn`).
- `POST /api/v1/oxygen-cylinders` — Register cylinder (`unique serial_number`) and record initial `RECEIVE` movement.
- `GET /api/v1/oxygen-cylinders/{cylinder}` — Cylinder details + full append-only movement history (`fromFacility` / `toFacility` included).
- `POST /api/v1/oxygen-cylinders/{cylinder}/transition` — Locked state-machine transition (`FILL`, `DISPATCH`, `RETURN`, `TRANSFER`, `MAINTENANCE_START`, `MAINTENANCE_COMPLETE`, `MARK_DAMAGED`, `WITHDRAW`, `ADJUSTMENT` [`SYSTEM_ADMIN` only]); restricts `RETURN` target status strictly to `EMPTY`, `FULL`, or `DAMAGED` (requiring documented `reason` for `DAMAGED`), validates target facility ownership on `TRANSFER`, clears source facility department/warehouse/location associations on cross-facility transfer when omitted, and records every mutation + audit log atomically.
