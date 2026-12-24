<?php

namespace App\Http\Requests\Habilitations;

use Illuminate\Foundation\Http\FormRequest;

class ValidateHabilitationN1Request extends FormRequest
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
            'action' => 'required|in:approuver,rejeter',
            'comment_n1' => 'nullable|string|required_if:action,rejeter',
            'signature_n1' => 'nullable|string',
            'use_registered_signature' => 'nullable|boolean',
        ];
    }
}
