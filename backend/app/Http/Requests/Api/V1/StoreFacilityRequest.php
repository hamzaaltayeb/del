<?php

namespace App\Http\Requests\Api\V1;

use App\Models\HealthFacility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFacilityRequest extends FormRequest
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
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:health_facilities,code'],
            'name_ar' => ['required', 'string', 'max:200'],
            'name_en' => ['required', 'string', 'max:200'],
            'facility_type' => ['required', Rule::in(HealthFacility::FACILITY_TYPES)],
            'ownership_type' => ['required', Rule::in(HealthFacility::OWNERSHIP_TYPES)],
            'locality_id' => ['required', 'integer', 'exists:localities,id'],
            'address_ar' => ['nullable', 'string', 'max:300'],
            'address_en' => ['nullable', 'string', 'max:300'],
            'public_phone' => ['nullable', 'string', 'max:40'],
            'internal_phone' => ['nullable', 'string', 'max:40'],
            'internal_email' => ['nullable', 'email:rfc', 'max:190'],
            'operational_status' => ['required', Rule::in(HealthFacility::OPERATIONAL_STATUSES)],
            'is_emergency_24_7' => ['required', 'boolean'],
            'total_beds' => ['required', 'integer', 'min:0', 'max:100000'],
            'icu_beds' => ['required', 'integer', 'min:0', 'lte:total_beds'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
