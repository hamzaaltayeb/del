<?php

namespace App\Http\Requests\Api\V1;

use App\Models\FacilityDepartment;
use App\Models\HealthFacility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacilityDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get('auth_user') !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var HealthFacility|null $facility */
        $facility = $this->route('facility');

        return [
            'department_catalog_id' => [
                'required',
                'integer',
                'exists:department_catalog,id',
                Rule::unique('facility_departments', 'department_catalog_id')
                    ->where('facility_id', $facility?->id),
            ],
            'is_active' => ['sometimes', 'boolean'],
            'operational_status' => ['required', Rule::in(FacilityDepartment::OPERATIONAL_STATUSES)],
            'bed_capacity' => ['required', 'integer', 'min:0', 'max:10000'],
            'service_hours' => ['nullable', 'string', 'max:100'],
            'is_public_visible' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
