<?php

namespace App\Http\Requests\Missions;

use App\Models\Mission;
use App\Support\MissionValidation;
use Illuminate\Foundation\Http\FormRequest;

class UpdateMissionRequest extends FormRequest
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
        $user = $this->user();
        $action = $this->input('action', 'soumettre');
        $demandeurPeutModifier = $mission instanceof Mission
            && $user !== null
            && (int) $mission->demandeur_id === (int) $user->id
            && in_array($mission->status, ['brouillon', 'renvoye'], true);
        $estBrouillon = $action === 'brouillon' && $demandeurPeutModifier;

        return MissionValidation::reglesMission(! $estBrouillon);
    }
}
