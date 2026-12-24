<?php

namespace App\Http\Requests\Avances;

use App\Services\AvanceSalaireBaremeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAvanceSalaireDemandeRequest extends FormRequest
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
        $typesKeys = app(AvanceSalaireBaremeService::class)->keys();

        return [
            'type_avance' => ['required', Rule::in($typesKeys)],
            'mode_paiement' => ['nullable', Rule::in(['par_mois', 'par_tranche'])],
            'dates_tranches' => ['nullable', 'array', 'max:36'],
            'dates_tranches.*' => ['nullable', 'date'],
            'categorie_staff' => ['required', Rule::in(['non_cadre', 'cadre', 'emc'])],
            'compte_staff' => ['nullable', 'string', 'max:64'],
            'nombre_avance_en_cours' => ['nullable', 'integer', 'min:0', 'max:50'],
            'montant' => ['required', 'numeric', 'min:1'],
            'duree_mois' => ['required', 'integer', 'min:1', 'max:12'],
            'date_premiere_echeance' => ['required', 'date'],
            'salaire_net' => ['nullable', 'numeric', 'min:0'],
            'salaire_domicilie' => ['nullable', 'boolean'],
            'taux_interet_annuel_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }
}
