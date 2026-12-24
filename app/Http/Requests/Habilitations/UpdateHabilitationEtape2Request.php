<?php

namespace App\Http\Requests\Habilitations;

use Illuminate\Foundation\Http\FormRequest;

class UpdateHabilitationEtape2Request extends FormRequest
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
            'requested_profile' => 'required|string',
            'profile_type' => 'required|in:Consultation simple,Profil Specifique',
            'specific_profile' => 'nullable|string|required_if:profile_type,Profil Specifique',
            'applications' => 'required|array|min:1',
            'applications.*' => 'string',
            'other_application' => 'nullable|string|max:255',
            'comment_n1' => 'nullable|string',
        ];
    }
}
