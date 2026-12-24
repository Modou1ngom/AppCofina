<?php

namespace App\Http\Requests\Missions;

use App\Support\MissionRapport;
use App\Support\MissionValidation;
use Illuminate\Foundation\Http\FormRequest;

class SoumettreRapportMissionRequest extends FormRequest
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
        return array_merge(
            MissionRapport::reglesValidation(),
            [
                'signataire_nom' => ['required', 'string', 'max:255'],
                'signature' => MissionValidation::signatureObligatoire(),
                'pieces_jointes' => [
                    'nullable',
                    'array',
                    'max:'.MissionValidation::NB_MAX_PIECES_JOINTES_RAPPORT,
                ],
                'pieces_jointes.*' => [
                    'file',
                    'max:'.MissionValidation::TAILLE_MAX_PIECE_JOINTE_RAPPORT_KO,
                    'mimes:'.implode(',', MissionValidation::extensionsPiecesJointesRapport()),
                ],
            ],
        );
    }
}
