<?php

namespace App\Http\Requests\Missions;

use App\Models\Mission;
use App\Models\MissionParticipant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TraiterFacilitiesMissionRequest extends FormRequest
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
        $mission = $this->route('mission');
        $participantIds = [];
        if ($mission instanceof Mission) {
            $participantIds = MissionParticipant::query()
                ->where('mission_id', $mission->id)
                ->where('role_dans_mission', 'missionnaire')
                ->orderBy('id')
                ->pluck('id')
                ->all();
        }
        $nbMissionnaires = count($participantIds);

        $regles = [
            'chauffeurs_logistique' => ['present', 'array'],
            'missionnaires_autonomes' => ['required', 'array', 'size:'.$nbMissionnaires],
            'missionnaires_autonomes.*.participant_id' => ['required', 'integer', Rule::in($participantIds)],
            'missionnaires_autonomes.*.logement' => ['nullable', 'string', 'max:255'],
            'missionnaires_autonomes.*.per_diem' => ['nullable', 'numeric', 'min:0'],
            'missionnaires_autonomes.*.prix_transport' => ['nullable', 'numeric', 'min:0'],
            'missionnaires_autonomes.*.prix_logement' => ['nullable', 'numeric', 'min:0'],
            'missionnaires_autonomes.*.autres_frais' => ['nullable', 'numeric', 'min:0'],
            'missionnaires_autonomes.*.logistique_sites' => ['nullable', 'array'],
            'missionnaires_autonomes.*.logistique_sites.*.site' => ['required', 'string'],
            'missionnaires_autonomes.*.logistique_sites.*.nuits' => ['nullable', 'integer', 'min:0'],
            'missionnaires_autonomes.*.logistique_sites.*.prix_nuit' => ['nullable', 'numeric', 'min:0'],
            'missionnaires_autonomes.*.logistique_sites.*.jours' => ['nullable', 'integer', 'min:0'],
            'missionnaires_autonomes.*.logistique_sites.*.prix_journalier' => ['nullable', 'numeric', 'min:0'],
            'missionnaires_autonomes.*.logistique_sites.*.phase' => ['nullable', 'string'],
            'missionnaires_autonomes.*.logistique_sites.*.verrouille' => ['nullable', 'boolean'],
            'commentaire' => ['nullable', 'string', 'max:2000'],
        ];

        if ($this->input('chauffeurs_logistique', []) !== []) {
            $regles += [
                'chauffeurs_logistique.*.chauffeur_selection' => ['required', 'string', 'regex:/^(user|profil)-\d+$/'],
                'chauffeurs_logistique.*.participant_ids' => ['required', 'array', 'min:1'],
                'chauffeurs_logistique.*.participant_ids.*' => ['integer', Rule::in($participantIds)],
                'chauffeurs_logistique.*.vehicule' => ['nullable', 'string', 'max:255'],
                'chauffeurs_logistique.*.logement' => ['nullable', 'string', 'max:255'],
                'chauffeurs_logistique.*.jours' => ['nullable', 'integer', 'min:0'],
                'chauffeurs_logistique.*.per_diem' => ['nullable', 'numeric', 'min:0'],
                'chauffeurs_logistique.*.prix_carburant' => ['nullable', 'numeric', 'min:0'],
                'chauffeurs_logistique.*.prix_logement' => ['nullable', 'numeric', 'min:0'],
                'chauffeurs_logistique.*.autres_frais' => ['nullable', 'numeric', 'min:0'],
            ];
        }

        return $regles;
    }
}
