<?php

namespace App\Http\Requests\Missions;

use App\Models\Mission;
use App\Models\MissionParticipant;
use App\Support\MissionSites;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProlongerMissionRequest extends FormRequest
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
        $dateFin = null;
        if ($mission instanceof Mission) {
            $participantIds = MissionParticipant::query()
                ->where('mission_id', $mission->id)
                ->where('role_dans_mission', 'missionnaire')
                ->orderBy('id')
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $dateFin = $mission->date_fin?->format('Y-m-d');
        }

        return [
            'date_fin' => ['required', 'date', 'after:'.($dateFin ?? 'today')],
            'motif' => ['required', 'string', 'min:5', 'max:1000'],
            'missionnaire_ids' => ['required', 'array', 'min:1'],
            'missionnaire_ids.*' => ['integer', Rule::in($participantIds)],
            'sites_prolongation' => ['required', 'array', 'min:1'],
            'sites_prolongation.*' => ['string', Rule::in(MissionSites::allLabels())],
            'descriptions_sites_prolongation' => ['nullable', 'array'],
        ];
    }
}
