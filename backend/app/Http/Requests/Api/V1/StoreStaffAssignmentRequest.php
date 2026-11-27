<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreStaffAssignmentRequest extends FormRequest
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
        $facilityId = (int) $this->input('facility_id');

        return [
            'staff_member_id' => ['required', 'integer', 'exists:staff_members,id'],
            'facility_id' => ['required', 'integer', 'exists:health_facilities,id'],
            'facility_department_id' => [
                'nullable',
                'integer',
                Rule::exists('facility_departments', 'id')->where('facility_id', $facilityId),
            ],
            'assignment_role_ar' => ['required', 'string', 'max:120'],
            'assignment_role_en' => ['nullable', 'string', 'max:120'],
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
