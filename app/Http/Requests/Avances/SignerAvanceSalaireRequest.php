<?php

namespace App\Http\Requests\Avances;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SignerAvanceSalaireRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(['employe', 'rh', 'finance'])],
            'signature' => ['required', 'string', 'max:65000', 'regex:/^data:image\/(png|jpe?g|webp);base64,/'],
        ];
    }
}
