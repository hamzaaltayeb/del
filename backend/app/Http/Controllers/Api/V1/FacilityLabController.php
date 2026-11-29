<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FacilityDepartment;
use App\Models\FacilityDiagnosticTest;
use App\Models\FacilityEquipment;
use App\Models\HealthFacility;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FacilityLabController extends Controller
{
    public function index(Request $request, HealthFacility $facility): JsonResponse
    {
        $this->authorizeUser($request, 'viewAny', FacilityDiagnosticTest::class);

        $tests = FacilityDiagnosticTest::query()
            ->where('facility_id', $facility->id)
            ->with([
                'diagnosticTest:id,code,name_ar,name_en,category',
                'department:id,facility_id,department_catalog_id,operational_status',
                'department.departmentCatalog:id,code,name_ar,name_en',
                'equipment:id,facility_id,asset_code,name_ar,name_en,condition_status,quantity_total,quantity_functional',
                'requiredLabSupply:id,code,name_ar,name_en,category,unit_of_measure',
            ])
            ->orderBy('id', 'desc')
            ->get();

        return $this->successResponse($tests);
    }

    public function store(Request $request, HealthFacility $facility, AuditLogger $auditLogger): JsonResponse
    {
        $this->authorizeUser($request, 'manage', [FacilityDiagnosticTest::class, $facility]);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'diagnostic_test_catalog_id' => ['required', 'integer', 'exists:diagnostic_test_catalog,id'],
            'facility_department_id' => ['nullable', 'integer', 'exists:facility_departments,id'],
            'facility_equipment_id' => ['nullable', 'integer', 'exists:facility_equipment,id'],
            'required_lab_supply_id' => ['nullable', 'integer', 'exists:lab_supply_catalog,id'],
            'is_available' => ['sometimes', 'boolean'],
            'availability_status' => ['required', 'string', Rule::in(FacilityDiagnosticTest::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! empty($validated['facility_department_id'])) {
            $dept = FacilityDepartment::findOrFail($validated['facility_department_id']);
            if ($dept->facility_id !== $facility->id) {
                return $this->errorResponse('VALIDATION_ERROR', 'Department does not belong to this facility.', 422, [
                    'facility_department_id' => ['Department does not belong to this facility.'],
                ]);
            }
        }

        if (! empty($validated['facility_equipment_id'])) {
            $equip = FacilityEquipment::findOrFail($validated['facility_equipment_id']);
            if ($equip->facility_id !== $facility->id) {
                return $this->errorResponse('VALIDATION_ERROR', 'Equipment does not belong to this facility.', 422, [
                    'facility_equipment_id' => ['Equipment does not belong to this facility.'],
                ]);
            }
        }

        $exists = FacilityDiagnosticTest::where('facility_id', $facility->id)
            ->where('diagnostic_test_catalog_id', $validated['diagnostic_test_catalog_id'])
            ->exists();

        if ($exists) {
            return $this->errorResponse('DUPLICATE_FACILITY_TEST', 'This diagnostic test is already configured for the facility.', 422, [
                'diagnostic_test_catalog_id' => ['Diagnostic test already exists for this facility.'],
            ]);
        }

        $record = DB::transaction(function () use ($facility, $validated, $actor, $auditLogger, $request): FacilityDiagnosticTest {
            $record = FacilityDiagnosticTest::create([
                'facility_id' => $facility->id,
                'diagnostic_test_catalog_id' => $validated['diagnostic_test_catalog_id'],
                'facility_department_id' => $validated['facility_department_id'] ?? null,
                'facility_equipment_id' => $validated['facility_equipment_id'] ?? null,
                'required_lab_supply_id' => $validated['required_lab_supply_id'] ?? null,
                'is_available' => $validated['is_available'] ?? ($validated['availability_status'] === FacilityDiagnosticTest::STATUS_AVAILABLE || $validated['availability_status'] === FacilityDiagnosticTest::STATUS_LIMITED),
                'availability_status' => $validated['availability_status'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $auditLogger->log(
                'FACILITY_LAB_TEST_CONFIGURED',
                $actor->id,
                'facility_diagnostic_tests',
                (string) $record->id,
                [
                    'facility_id' => $facility->id,
                    'diagnostic_test_catalog_id' => $record->diagnostic_test_catalog_id,
                    'availability_status' => $record->availability_status,
                ],
                $request
            );

            return $record->load([
                'diagnosticTest:id,code,name_ar,name_en,category',
                'department.departmentCatalog:id,code,name_ar,name_en',
                'equipment:id,facility_id,asset_code,name_ar,name_en,condition_status,quantity_total,quantity_functional',
                'requiredLabSupply:id,code,name_ar,name_en,category,unit_of_measure',
            ]);
        });

        return $this->successResponse($record, 201);
    }

    public function update(
        Request $request,
        HealthFacility $facility,
        FacilityDiagnosticTest $labTest,
        AuditLogger $auditLogger
    ): JsonResponse {
        $this->assertBelongsToFacility($labTest->facility_id, $facility->id);
        $this->authorizeUser($request, 'manage', [FacilityDiagnosticTest::class, $facility, $labTest]);
        $actor = $this->authUser($request);

        $validated = $request->validate([
            'facility_department_id' => ['nullable', 'integer', 'exists:facility_departments,id'],
            'facility_equipment_id' => ['nullable', 'integer', 'exists:facility_equipment,id'],
            'required_lab_supply_id' => ['nullable', 'integer', 'exists:lab_supply_catalog,id'],
            'is_available' => ['sometimes', 'boolean'],
            'availability_status' => ['sometimes', 'string', Rule::in(FacilityDiagnosticTest::STATUSES)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        if (! empty($validated['facility_department_id'])) {
            $dept = FacilityDepartment::findOrFail($validated['facility_department_id']);
            if ($dept->facility_id !== $facility->id) {
                return $this->errorResponse('VALIDATION_ERROR', 'Department does not belong to this facility.', 422, [
                    'facility_department_id' => ['Department does not belong to this facility.'],
                ]);
            }
        }

        if (! empty($validated['facility_equipment_id'])) {
            $equip = FacilityEquipment::findOrFail($validated['facility_equipment_id']);
            if ($equip->facility_id !== $facility->id) {
                return $this->errorResponse('VALIDATION_ERROR', 'Equipment does not belong to this facility.', 422, [
                    'facility_equipment_id' => ['Equipment does not belong to this facility.'],
                ]);
            }
        }

        if (array_key_exists('availability_status', $validated) && ! array_key_exists('is_available', $validated)) {
            $validated['is_available'] = in_array(
                $validated['availability_status'],
                [FacilityDiagnosticTest::STATUS_AVAILABLE, FacilityDiagnosticTest::STATUS_LIMITED],
                true
            );
        }

        $updated = DB::transaction(function () use ($facility, $labTest, $validated, $actor, $auditLogger, $request): FacilityDiagnosticTest {
            $labTest->update($validated);

            $auditLogger->log(
                'FACILITY_LAB_TEST_UPDATED',
                $actor->id,
                'facility_diagnostic_tests',
                (string) $labTest->id,
                [
                    'facility_id' => $facility->id,
                    'availability_status' => $labTest->availability_status,
                    'is_available' => $labTest->is_available,
                ],
                $request
            );

            return $labTest->fresh([
                'diagnosticTest:id,code,name_ar,name_en,category',
                'department.departmentCatalog:id,code,name_ar,name_en',
                'equipment:id,facility_id,asset_code,name_ar,name_en,condition_status,quantity_total,quantity_functional',
                'requiredLabSupply:id,code,name_ar,name_en,category,unit_of_measure',
            ]);
        });

        return $this->successResponse($updated);
    }

    public function destroy(
        Request $request,
        HealthFacility $facility,
        FacilityDiagnosticTest $labTest,
        AuditLogger $auditLogger
    ): JsonResponse {
        $this->assertBelongsToFacility($labTest->facility_id, $facility->id);
        $this->authorizeUser($request, 'delete', [FacilityDiagnosticTest::class, $facility, $labTest]);
        $actor = $this->authUser($request);

        DB::transaction(function () use ($facility, $labTest, $actor, $auditLogger, $request): void {
            $id = (string) $labTest->id;
            $labTest->delete();

            $auditLogger->log(
                'FACILITY_LAB_TEST_DELETED',
                $actor->id,
                'facility_diagnostic_tests',
                $id,
                ['facility_id' => $facility->id],
                $request
            );
        });

        return $this->successResponse(['deleted' => true]);
    }
}
