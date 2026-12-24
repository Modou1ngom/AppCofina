<?php

namespace App\Http\Requests\Avances;

use Illuminate\Foundation\Http\FormRequest;

class DecisionRhAvanceSalaireRequest extends FormRequest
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
            'decision' => ['required', 'in:approuve,rejete,attente'],
            'commentaire' => ['nullable', 'string', 'max:2000'],
            'suite_rh' => ['nullable', 'in:cloture_rh,transmettre_cfo,transmettre_md'],
        ];
    }
}
