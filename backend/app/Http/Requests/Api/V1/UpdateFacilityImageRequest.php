<?php

namespace App\Http\Requests\Api\V1;

use App\Models\FacilityImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFacilityImageRequest extends FormRequest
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
            'visibility' => ['sometimes', 'required', Rule::in(FacilityImage::VISIBILITIES)],
            'image_type' => ['sometimes', 'required', Rule::in(FacilityImage::IMAGE_TYPES)],
            'caption_ar' => ['nullable', 'string', 'max:255'],
            'caption_en' => ['nullable', 'string', 'max:255'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }
}
