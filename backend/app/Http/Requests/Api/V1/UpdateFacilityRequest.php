<?php

namespace App\Http\Requests\Api\V1;

use App\Models\HealthFacility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFacilityRequest extends FormRequest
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
        $facilityId = $facility?->id;

        return [
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('health_facilities', 'code')->ignore($facilityId),
            ],
            'name_ar' => ['sometimes', 'required', 'string', 'max:200'],
            'name_en' => ['sometimes', 'required', 'string', 'max:200'],
            'facility_type' => ['sometimes', 'required', Rule::in(HealthFacility::FACILITY_TYPES)],
            'ownership_type' => ['sometimes', 'required', Rule::in(HealthFacility::OWNERSHIP_TYPES)],
            'locality_id' => ['sometimes', 'required', 'integer', 'exists:localities,id'],
            'address_ar' => ['nullable', 'string', 'max:300'],
            'address_en' => ['nullable', 'string', 'max:300'],
            'public_phone' => ['nullable', 'string', 'max:40'],
            'internal_phone' => ['nullable', 'string', 'max:40'],
            'internal_email' => ['nullable', 'email:rfc', 'max:190'],
            'operational_status' => ['sometimes', 'required', Rule::in(HealthFacility::OPERATIONAL_STATUSES)],
            'is_emergency_24_7' => ['sometimes', 'boolean'],
            'total_beds' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000'],
            'icu_beds' => ['sometimes', 'required', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            /** @var HealthFacility|null $facility */
            $facility = $this->route('facility');
            $totalBeds = (int) ($this->input('total_beds', $facility?->total_beds ?? 0));
            $icuBeds = (int) ($this->input('icu_beds', $facility?->icu_beds ?? 0));

            if ($icuBeds > $totalBeds) {
                $validator->errors()->add('icu_beds', 'ICU beds cannot exceed total beds.');
            }
        });
    }
}
