<?php

namespace App\Http\Requests\Missions;

use App\Support\MissionValidation;
use Illuminate\Foundation\Http\FormRequest;

class StoreMissionRequest extends FormRequest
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
        $estBrouillon = $this->input('action', 'soumettre') === 'brouillon';

        return MissionValidation::reglesMission(! $estBrouillon);
    }
}
