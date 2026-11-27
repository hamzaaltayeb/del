<?php

namespace App\Http\Requests\Api\V1;

use App\Models\FacilityDepartment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFacilityDepartmentRequest extends FormRequest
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
        return [
            'is_active' => ['sometimes', 'boolean'],
            'operational_status' => ['sometimes', 'required', Rule::in(FacilityDepartment::OPERATIONAL_STATUSES)],
            'bed_capacity' => ['sometimes', 'required', 'integer', 'min:0', 'max:10000'],
            'service_hours' => ['nullable', 'string', 'max:100'],
            'is_public_visible' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
