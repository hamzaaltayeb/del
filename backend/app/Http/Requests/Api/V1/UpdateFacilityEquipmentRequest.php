<?php

namespace App\Http\Requests\Api\V1;

use App\Models\FacilityEquipment;
use App\Models\HealthFacility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFacilityEquipmentRequest extends FormRequest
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
        /** @var FacilityEquipment|null $equipment */
        $equipment = $this->route('equipment');

        return [
            'facility_department_id' => [
                'nullable',
                'integer',
                Rule::exists('facility_departments', 'id')->where('facility_id', $facility?->id),
            ],
            'asset_code' => [
                'nullable',
                'string',
                'max:60',
                'regex:/^[A-Za-z0-9_-]+$/',
                Rule::unique('facility_equipment', 'asset_code')
                    ->where('facility_id', $facility?->id)
                    ->ignore($equipment?->id),
            ],
            'name_ar' => ['sometimes', 'required', 'string', 'max:180'],
            'name_en' => ['nullable', 'string', 'max:180'],
            'category' => ['sometimes', 'required', Rule::in(FacilityEquipment::CATEGORIES)],
            'quantity_total' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'quantity_functional' => ['sometimes', 'required', 'integer', 'min:0'],
            'condition_status' => ['sometimes', 'required', Rule::in(FacilityEquipment::CONDITION_STATUSES)],
            'manufacturer' => ['nullable', 'string', 'max:120'],
            'model_number' => ['nullable', 'string', 'max:120'],
            'serial_number' => ['nullable', 'string', 'max:120'],
            'last_inspected_at' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            /** @var FacilityEquipment|null $equipment */
            $equipment = $this->route('equipment');
            $total = (int) ($this->input('quantity_total', $equipment?->quantity_total ?? 1));
            $functional = (int) ($this->input('quantity_functional', $equipment?->quantity_functional ?? 0));

            if ($functional > $total) {
                $validator->errors()->add('quantity_functional', 'Functional quantity cannot exceed total quantity.');
            }
        });
    }
}
