<?php

namespace App\Http\Requests\Avances;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IntegrerAvanceSalaireRequest extends FormRequest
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
            'date_de_valeur' => ['nullable', 'date'],
            'code_operation' => ['nullable', 'string', 'max:32'],
            'libelle_ecriture' => ['nullable', 'string', 'max:255'],
            'ligne_credite.no_compte' => ['nullable', 'string', 'max:64'],
            'ligne_credite.sens' => ['nullable', Rule::in(['credite', 'debute'])],
            'ligne_credite.montant' => ['nullable', 'numeric', 'min:0'],
            'ligne_credite.code_agence' => ['nullable', 'string', 'max:255'],
            'ligne_debute.no_compte' => ['nullable', 'string', 'max:64'],
            'ligne_debute.sens' => ['nullable', Rule::in(['credite', 'debute'])],
            'ligne_debute.montant' => ['nullable', 'numeric', 'min:0'],
            'ligne_debute.code_agence' => ['nullable', 'string', 'max:255'],
        ];
    }
}
