<?php

namespace App\Http\Requests\Api\V1;

use App\Models\StaffAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStaffAssignmentRequest extends FormRequest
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
        /** @var StaffAssignment|null $assignment */
        $assignment = $this->route('staffAssignment');

        return [
            'facility_department_id' => [
                'nullable',
                'integer',
                Rule::exists('facility_departments', 'id')->where('facility_id', $assignment?->facility_id),
            ],
            'assignment_role_ar' => ['sometimes', 'required', 'string', 'max:120'],
            'assignment_role_en' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
