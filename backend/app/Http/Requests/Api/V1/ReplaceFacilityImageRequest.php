<?php

namespace App\Http\Requests\Api\V1;

use App\Models\FacilityImage;
use Illuminate\Foundation\Http\FormRequest;

class ReplaceFacilityImageRequest extends FormRequest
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
        ];
    }
}
