<?php

namespace App\Http\Requests\Habilitations;

use Illuminate\Foundation\Http\FormRequest;

class ExecuteHabilitationItRequest extends FormRequest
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
            'comment_it' => 'nullable|string',
            'notify_requester' => 'boolean',
            'notify_n1' => 'boolean',
        ];
    }
}
