<?php

namespace App\Http\Requests\Profils;

use App\Models\Profil;
use App\Models\User;
use App\Support\ProfilValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfilRequest extends FormRequest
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
        $profil = $this->route('profil');
        $profilId = $profil instanceof Profil ? $profil->id : $profil;
        $email = $this->input('email', $profil instanceof Profil ? ($profil->email ?? '') : '');

        $linkedUserId = User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim((string) $email))])
            ->value('id');

        $rules = [
            'nom' => 'sometimes|required|string|max:255',
            'prenom' => 'sometimes|required|string|max:255',
            'matricule' => 'sometimes|required|string|max:50|unique:profiles,matricule,'.$profilId,
            'fonction' => ['nullable', 'string', 'max:255'],
            'departement' => 'nullable|string',
            'email' => [
                'nullable',
                'email',
                Rule::unique('profiles', 'email')->ignore($profilId),
                Rule::unique('users', 'email')->ignore($linkedUserId),
            ],
            'telephone' => ['nullable', 'string', 'max:64', 'regex:/^[0-9+\\s\\/.()-]{6,64}$/'],
            'site' => 'nullable|string|max:100',
            'numero_compte' => 'nullable|string|max:255',
            'code_agence' => 'nullable|string|max:255',
            'filiale_id' => 'nullable|integer|exists:filiales,id',
            'type_contrat' => 'nullable|in:CDI,CDD,Stagiaire,Autre',
            'statut' => 'nullable|in:actif,inactif',
            'statut_rh' => 'nullable|string|max:255',
            'type_office' => 'nullable|in:Back Office,Front Office',
            'n_plus_1_id' => 'nullable|exists:profiles,id',
            'date_entree' => 'nullable|date',
            'date_sortie' => 'nullable|date',
            'motif_depart' => 'nullable|string|max:255',
        ] + ProfilValidation::rhFieldRules() + [
            'signature' => 'nullable|string',
            'replace_signature' => 'nullable|boolean',
            'signature_file' => 'nullable|image|max:2048',
        ] + ProfilValidation::piecesDossierRules();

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
