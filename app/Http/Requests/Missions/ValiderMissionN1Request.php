<?php

namespace App\Http\Requests\Missions;

use App\Models\Mission;
use App\Services\MissionAccessService;
use App\Support\MissionValidation;
use Illuminate\Foundation\Http\FormRequest;

class ValiderMissionN1Request extends FormRequest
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
        $validationCombinee = false;

        if ($mission instanceof Mission && $user !== null && $user->isDga()) {
            $access = app(MissionAccessService::class);
            if ($mission->current_step === Mission::STEP_ATTENTE_N1 && $access->estN1Validateur($user, $mission)) {
                $validationCombinee = true;
            } elseif ($mission->current_step === Mission::STEP_ATTENTE_DGA && $access->estDemandeur($user, $mission)) {
                $validationCombinee = true;
            }
        }

        return [
            'commentaire' => ['nullable', 'string', 'max:2000'],
            'signature' => $validationCombinee
                ? MissionValidation::signatureObligatoire()
                : MissionValidation::reglesSignatureMission(),
        ];
    }
}
