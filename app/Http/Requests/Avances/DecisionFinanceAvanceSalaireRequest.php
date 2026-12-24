<?php

namespace App\Http\Requests\Avances;

use Illuminate\Foundation\Http\FormRequest;

class DecisionFinanceAvanceSalaireRequest extends FormRequest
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
        ];
    }
}
