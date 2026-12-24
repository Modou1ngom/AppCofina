<?php

namespace App\Http\Requests\Profils;

use App\Models\User;
use App\Support\ProfilValidation;
use App\Support\StaffDossierEtapes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProfilRequest extends FormRequest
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
        $email = strtolower(trim((string) $this->input('email', '')));
        $compteExistantId = $email === ''
            ? null
            : User::query()->whereRaw('LOWER(TRIM(email)) = ?', [$email])->value('id');

        $rules = [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'fonction' => ['nullable', 'string', 'max:255'],
            'departement' => 'nullable|string',
            'email' => [
                'nullable',
                'email',
                'unique:profiles,email',
                Rule::unique('users', 'email')->ignore($compteExistantId),
            ],
            'telephone' => ['nullable', 'string', 'max:64', 'regex:/^[0-9+\\s\\/.()-]{6,64}$/'],
            'site' => 'nullable|string|max:100',
            'numero_compte' => 'nullable|string|max:255',
            'code_agence' => 'nullable|string|max:255',
            'filiale_id' => 'nullable|integer|exists:filiales,id',
            'type_contrat' => 'nullable|in:CDI,CDD,Stagiaire,Autre',
            'statut' => 'nullable|in:actif,inactif,suspendu,sorti',
            'statut_rh' => 'nullable|string|max:255',
            'type_office' => 'nullable|in:Back Office,Front Office',
            'n_plus_1_id' => 'nullable|exists:profiles,id',
            'date_entree' => 'nullable|date',
            'motif_arrivee' => 'nullable|string|max:255',
        ] + ProfilValidation::rhFieldRules();

        $rules += ProfilValidation::piecesDossierRules();

        if (StaffDossierEtapes::peutVoirRemuneration($this->user())) {
            $rules += ProfilValidation::remunerationRules();
            $rules['remuneration_piece'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';
        }

        if (in_array($this->input('type_contrat'), ['CDD', 'Stagiaire'], true)) {
            $rules['date_fin_contrat'] = 'required|date';
        }

        return $rules;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ProfilValidation::piecesDossierMessages();
    }
}
