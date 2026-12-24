<?php

namespace App\Http\Requests\Habilitations;

use Illuminate\Foundation\Http\FormRequest;

class ValidateHabilitationControlRequest extends FormRequest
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
            'comment_control' => 'nullable|string|required_if:action,rejeter',
            'signature_control' => 'nullable|string',
            'use_registered_signature' => 'nullable|boolean',
        ];
    }
}
