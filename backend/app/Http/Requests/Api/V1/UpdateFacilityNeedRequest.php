<?php

namespace App\Http\Requests\Api\V1;

use App\Models\FacilityNeed;
use App\Models\HealthFacility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFacilityNeedRequest extends FormRequest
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
        /** @var FacilityNeed|null $need */
        $need = $this->route('need');
        $reportedDate = $this->input('reported_date', $need?->reported_date?->format('Y-m-d') ?? '1900-01-01');

        return [
            'facility_department_id' => [
                'nullable',
                'integer',
                Rule::exists('facility_departments', 'id')->where('facility_id', $facility?->id),
            ],
            'category' => ['sometimes', 'required', Rule::in(FacilityNeed::CATEGORIES)],
            'title_ar' => ['sometimes', 'required', 'string', 'max:200'],
            'title_en' => ['nullable', 'string', 'max:200'],
            'description' => ['sometimes', 'required', 'string', 'max:4000'],
            'priority' => ['sometimes', 'required', Rule::in(FacilityNeed::PRIORITIES)],
            'requested_quantity' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'unit_label' => ['nullable', 'string', 'max:50'],
            'status' => ['sometimes', 'required', Rule::in(FacilityNeed::STATUSES)],
            'reported_date' => ['sometimes', 'required', 'date_format:Y-m-d'],
            'target_date' => ['nullable', 'date_format:Y-m-d', "after_or_equal:{$reportedDate}"],
            'internal_notes' => ['nullable', 'string', 'max:3000'],
        ];
    }
}
