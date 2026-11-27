<?php

namespace App\Http\Requests\Api\V1;

use App\Models\StaffAssignment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EndStaffAssignmentRequest extends FormRequest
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
        $startDate = $assignment?->start_date?->format('Y-m-d') ?? '1900-01-01';

        return [
            'end_date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$startDate}"],
            'status' => [
                'required',
                Rule::in([
                    StaffAssignment::STATUS_COMPLETED,
                    StaffAssignment::STATUS_TRANSFERRED,
                    StaffAssignment::STATUS_CANCELLED,
                ]),
            ],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
