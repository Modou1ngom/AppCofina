<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationRequest extends FormRequest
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
        $application = $this->route('application');

        return [
            'nom' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('applications', 'nom')->ignore($application?->id),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'actif' => ['sometimes', 'boolean'],
            'ordre' => ['sometimes', 'integer', 'min:0', 'max:9999'],
        ];
    }
}
