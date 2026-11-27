<?php

namespace App\Http\Requests\Api\V1;

use App\Models\FacilityImage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UploadFacilityImageRequest extends FormRequest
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
            'image' => ['required', 'file', 'max:'.FacilityImage::MAX_FILE_SIZE_KB],
            'visibility' => ['required', Rule::in(FacilityImage::VISIBILITIES)],
            'image_type' => ['required', Rule::in(FacilityImage::IMAGE_TYPES)],
            'caption_ar' => ['nullable', 'string', 'max:255'],
            'caption_en' => ['nullable', 'string', 'max:255'],
            'is_primary' => ['sometimes', 'boolean'],
        ];
    }
}
