<?php

namespace App\Http\Requests\Api\V1;

use App\Models\StaffMember;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffMemberRequest extends FormRequest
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
        /** @var StaffMember|null $staffMember */
        $staffMember = $this->route('staffMember');

        return [
            'employee_code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('staff_members', 'employee_code')->ignore($staffMember?->id),
            ],
            'full_name_ar' => ['sometimes', 'required', 'string', 'max:150'],
            'full_name_en' => ['nullable', 'string', 'max:150'],
            'cadre_category' => ['sometimes', 'required', Rule::in(StaffMember::CADRE_CATEGORIES)],
            'specialization_ar' => ['nullable', 'string', 'max:150'],
            'specialization_en' => ['nullable', 'string', 'max:150'],
            'license_number' => ['nullable', 'string', 'max:80'],
            'employment_type' => ['sometimes', 'required', Rule::in(StaffMember::EMPLOYMENT_TYPES)],
            'employment_status' => ['sometimes', 'required', Rule::in(StaffMember::EMPLOYMENT_STATUSES)],
            'primary_facility_id' => ['nullable', 'integer', 'exists:health_facilities,id'],
            'private_phone' => ['nullable', 'string', 'max:40'],
            'private_email' => ['nullable', 'email:rfc', 'max:190'],
            'national_id_masked' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
