<?php

namespace App\Http\Requests\Missions;

use Illuminate\Foundation\Http\FormRequest;

class RenvoyerMissionRequest extends FormRequest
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
            'commentaire' => ['required', 'string', 'min:5', 'max:1000'],
            'destination_renvoi' => ['nullable', 'in:facilities,demandeur'],
        ];
    }
}
