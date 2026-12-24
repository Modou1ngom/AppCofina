<?php

namespace App\Http\Requests\Missions;

use App\Support\MissionValidation;
use Illuminate\Foundation\Http\FormRequest;

class ValiderMissionSignatureRequest extends FormRequest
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
            'commentaire' => ['nullable', 'string', 'max:2000'],
            'signature' => MissionValidation::signatureObligatoire(),
        ];
    }
}
