<?php

namespace App\Services;

use App\Models\FacilityDepartment;
use App\Models\OxygenCylinder;
use App\Models\OxygenCylinderMovement;
use App\Models\UserAccount;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OxygenCylinderService
{
    public function register(array $data, UserAccount $actor): OxygenCylinder
    {
        return DB::transaction(function () use ($data, $actor): OxygenCylinder {
            $facilityId = (int) $data['facility_id'];
            $this->assertDepartmentMatchesFacility($data['facility_department_id'] ?? null, $facilityId);
            $this->assertWarehouseMatchesFacility($data['warehouse_id'] ?? null, $facilityId);

            $status = $data['status'] ?? OxygenCylinder::STATUS_FULL;
            $cylinder = OxygenCylinder::create([
                'facility_id' => $facilityId,
                'warehouse_id' => $data['warehouse_id'] ?? null,
                'facility_department_id' => $data['facility_department_id'] ?? null,
                'serial_number' => $data['serial_number'],
                'capacity_liters' => $data['capacity_liters'],
                'gas_type' => $data['gas_type'] ?? 'MEDICAL_OXYGEN',
                'status' => $status,
                'current_location_note' => $data['current_location_note'] ?? null,
                'last_filled_at' => $status === OxygenCylinder::STATUS_FULL ? now() : null,
                'last_inspected_at' => $data['last_inspected_at'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            OxygenCylinderMovement::create([
                'oxygen_cylinder_id' => $cylinder->id,
                'reference_code' => 'OXY-'.strtoupper(Str::random(8)),
                'movement_type' => OxygenCylinderMovement::TYPE_RECEIVE,
                'from_status' => $status,
                'to_status' => $status,
                'to_facility_id' => $facilityId,
                'to_department_id' => $cylinder->facility_department_id,
                'volume_liters' => $cylinder->capacity_liters,
                'reason' => 'Initial cylinder registration',
                'performed_by_user_id' => $actor->id,
                'performed_at' => now(),
            ]);

            return $cylinder->load(['facility', 'warehouse', 'department']);
        });
    }

    public function transition(OxygenCylinder $cylinder, array $data, UserAccount $actor): OxygenCylinder
    {
        return DB::transaction(function () use ($cylinder, $data, $actor): OxygenCylinder {
            /** @var OxygenCylinder $locked */
            $locked = OxygenCylinder::whereKey($cylinder->id)->lockForUpdate()->firstOrFail();

            $type = $data['movement_type'];
            $fromStatus = $locked->status;
            $fromFacilityId = $locked->facility_id;
            $fromDepartmentId = $locked->facility_department_id;

            $toFacilityId = isset($data['to_facility_id']) ? (int) $data['to_facility_id'] : $fromFacilityId;
            $isCrossFacility = $toFacilityId !== $fromFacilityId;

            if ($isCrossFacility) {
                if ($type !== OxygenCylinderMovement::TYPE_TRANSFER && $type !== OxygenCylinderMovement::TYPE_ADJUSTMENT) {
                    throw ValidationException::withMessages([
                        'to_facility_id' => ['Facility ownership can only change during a TRANSFER or authorized ADJUSTMENT movement.'],
                    ]);
                }
                $toDepartmentId = array_key_exists('to_department_id', $data) && $data['to_department_id'] !== null
                    ? (int) $data['to_department_id']
                    : null;
                $toWarehouseId = array_key_exists('warehouse_id', $data) && $data['warehouse_id'] !== null
                    ? (int) $data['warehouse_id']
                    : null;
            } else {
                $toDepartmentId = array_key_exists('to_department_id', $data)
                    ? ($data['to_department_id'] !== null ? (int) $data['to_department_id'] : null)
                    : $locked->facility_department_id;
                $toWarehouseId = array_key_exists('warehouse_id', $data)
                    ? ($data['warehouse_id'] !== null ? (int) $data['warehouse_id'] : null)
                    : $locked->warehouse_id;
            }

            if ($locked->status === OxygenCylinder::STATUS_WITHDRAWN && $type !== OxygenCylinderMovement::TYPE_ADJUSTMENT) {
                throw ValidationException::withMessages([
                    'status' => ['Withdrawn cylinders cannot undergo operational movements.'],
                ]);
            }

            $toStatus = match ($type) {
                OxygenCylinderMovement::TYPE_FILL => $this->guardFrom($fromStatus, [OxygenCylinder::STATUS_EMPTY], OxygenCylinder::STATUS_FULL, 'Only EMPTY cylinders can be filled.'),
                OxygenCylinderMovement::TYPE_DISPATCH => $this->guardFrom($fromStatus, [OxygenCylinder::STATUS_FULL], OxygenCylinder::STATUS_IN_USE, 'Only FULL cylinders can be dispatched into use.'),
                OxygenCylinderMovement::TYPE_RETURN => $this->resolveReturnStatus($fromStatus, $data),
                OxygenCylinderMovement::TYPE_TRANSFER => $this->guardFrom($fromStatus, [OxygenCylinder::STATUS_FULL, OxygenCylinder::STATUS_EMPTY], $fromStatus, 'Only stored FULL or EMPTY cylinders can be transferred.'),
                OxygenCylinderMovement::TYPE_MAINTENANCE_START => $this->guardFrom($fromStatus, [OxygenCylinder::STATUS_FULL, OxygenCylinder::STATUS_EMPTY, OxygenCylinder::STATUS_DAMAGED], OxygenCylinder::STATUS_MAINTENANCE, 'Cannot send an IN_USE cylinder directly to maintenance without returning it first.'),
                OxygenCylinderMovement::TYPE_MAINTENANCE_COMPLETE => $this->guardFrom($fromStatus, [OxygenCylinder::STATUS_MAINTENANCE], OxygenCylinder::STATUS_EMPTY, 'Only cylinders in MAINTENANCE can complete maintenance.'),
                OxygenCylinderMovement::TYPE_MARK_DAMAGED => $this->guardFrom($fromStatus, [OxygenCylinder::STATUS_FULL, OxygenCylinder::STATUS_EMPTY, OxygenCylinder::STATUS_IN_USE, OxygenCylinder::STATUS_MAINTENANCE], OxygenCylinder::STATUS_DAMAGED, 'Cylinder cannot be marked damaged from its current state.'),
                OxygenCylinderMovement::TYPE_WITHDRAW => $this->guardFrom($fromStatus, [OxygenCylinder::STATUS_EMPTY, OxygenCylinder::STATUS_DAMAGED, OxygenCylinder::STATUS_MAINTENANCE], OxygenCylinder::STATUS_WITHDRAWN, 'Return or empty cylinder before withdrawing from service.'),
                OxygenCylinderMovement::TYPE_ADJUSTMENT => $this->authorizeAdminAdjustment($actor, $data),
                default => throw ValidationException::withMessages(['movement_type' => ['Invalid oxygen movement type.']]),
            };

            if ($type === OxygenCylinderMovement::TYPE_RETURN && ! array_key_exists('to_department_id', $data)) {
                $toDepartmentId = null;
            }

            $this->assertDepartmentMatchesFacility($toDepartmentId, $toFacilityId);
            $this->assertWarehouseMatchesFacility($toWarehouseId, $toFacilityId);

            $locked->status = $toStatus;
            $locked->facility_id = $toFacilityId;
            $locked->facility_department_id = $toDepartmentId;
            $locked->warehouse_id = $toWarehouseId;

            if (array_key_exists('current_location_note', $data)) {
                $locked->current_location_note = $data['current_location_note'];
            } elseif ($isCrossFacility) {
                $locked->current_location_note = null;
            }

            if ($type === OxygenCylinderMovement::TYPE_FILL) {
                $locked->last_filled_at = now();
            }
            if ($type === OxygenCylinderMovement::TYPE_MAINTENANCE_COMPLETE) {
                $locked->last_inspected_at = now()->toDateString();
            }
            $locked->save();

            $movementReason = isset($data['reason']) ? trim((string) $data['reason']) : null;
            if ($movementReason === '' || $movementReason === null) {
                $movementReason = $locked->current_location_note;
            } elseif ($locked->current_location_note !== null && $isCrossFacility) {
                $movementReason = "{$movementReason} [Location: {$locked->current_location_note}]";
            }

            OxygenCylinderMovement::create([
                'oxygen_cylinder_id' => $locked->id,
                'reference_code' => $data['reference_code'] ?? ('OXY-'.strtoupper(Str::random(8))),
                'movement_type' => $type,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'from_facility_id' => $fromFacilityId,
                'to_facility_id' => $toFacilityId,
                'from_department_id' => $fromDepartmentId,
                'to_department_id' => $toDepartmentId,
                'pressure_bar' => $data['pressure_bar'] ?? null,
                'volume_liters' => $data['volume_liters'] ?? null,
                'reason' => $movementReason,
                'performed_by_user_id' => $actor->id,
                'performed_at' => now(),
            ]);

            return $locked->load(['facility', 'warehouse', 'department']);
        });
    }

    private function resolveReturnStatus(string $currentStatus, array $data): string
    {
        if ($currentStatus !== OxygenCylinder::STATUS_IN_USE) {
            throw ValidationException::withMessages(['status' => ['Only IN_USE cylinders can be returned.']]);
        }

        $target = $data['to_status'] ?? OxygenCylinder::STATUS_EMPTY;
        if (! in_array($target, OxygenCylinder::RETURN_ALLOWED_STATUSES, true)) {
            throw ValidationException::withMessages([
                'to_status' => ['RETURN can only transition to EMPTY, FULL, or DAMAGED.'],
            ]);
        }

        if ($target === OxygenCylinder::STATUS_DAMAGED && empty(trim((string) ($data['reason'] ?? '')))) {
            throw ValidationException::withMessages([
                'reason' => ['A documented reason is required when returning a cylinder as DAMAGED.'],
            ]);
        }

        return $target;
    }

    private function guardFrom(string $current, array $allowedFrom, string $targetStatus, string $errorMessage): string
    {
        if (! in_array($current, $allowedFrom, true)) {
            throw ValidationException::withMessages(['status' => [$errorMessage]]);
        }

        return $targetStatus;
    }

    private function authorizeAdminAdjustment(UserAccount $actor, array $data): string
    {
        if (! $actor->hasRole(UserAccount::ROLE_SYSTEM_ADMIN) || empty(trim((string) ($data['reason'] ?? '')))) {
            throw ValidationException::withMessages([
                'movement_type' => ['Oxygen cylinder adjustment requires SYSTEM_ADMIN role and a documented reason.'],
            ]);
        }

        $target = $data['to_status'] ?? OxygenCylinder::STATUS_EMPTY;
        if (! in_array($target, OxygenCylinder::STATUSES, true)) {
            throw ValidationException::withMessages([
                'to_status' => ['Invalid target status for oxygen cylinder adjustment.'],
            ]);
        }

        return $target;
    }

    private function assertDepartmentMatchesFacility(?int $departmentId, int $facilityId): void
    {
        if ($departmentId === null) {
            return;
        }
        $dept = FacilityDepartment::findOrFail($departmentId);
        if ($dept->facility_id !== $facilityId) {
            throw ValidationException::withMessages([
                'facility_department_id' => ['Selected department does not belong to the target facility.'],
            ]);
        }
    }

    private function assertWarehouseMatchesFacility(?int $warehouseId, int $facilityId): void
    {
        if ($warehouseId === null) {
            return;
        }
        $warehouse = Warehouse::findOrFail($warehouseId);
        if ($warehouse->facility_id !== $facilityId) {
            throw ValidationException::withMessages([
                'warehouse_id' => ['Selected warehouse does not belong to the target facility.'],
            ]);
        }
    }
}
