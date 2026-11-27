<?php

namespace App\Http\Requests\Api\V1;

use App\Models\FacilityNeed;
use App\Models\HealthFacility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacilityNeedRequest extends FormRequest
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
            'facility_department_id' => [
                'nullable',
                'integer',
                Rule::exists('facility_departments', 'id')->where('facility_id', $facility?->id),
            ],
            'category' => ['required', Rule::in(FacilityNeed::CATEGORIES)],
            'title_ar' => ['required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'description' => ['required', 'string', 'max:4000'],
            'priority' => ['required', Rule::in(FacilityNeed::PRIORITIES)],
            'requested_quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'unit_label' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', Rule::in(FacilityNeed::STATUSES)],
            'reported_date' => ['required', 'date_format:Y-m-d'],
            'target_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:reported_date'],
            'internal_notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
