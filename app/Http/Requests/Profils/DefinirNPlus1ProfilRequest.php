<?php

namespace App\Http\Requests\Profils;

use App\Models\Profil;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DefinirNPlus1ProfilRequest extends FormRequest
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

        return [
            'n_plus_1_id' => ['required', 'integer', 'exists:profiles,id', Rule::notIn([$profilId])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'n_plus_1_id.required' => 'Choisissez le N+1.',
            'n_plus_1_id.not_in' => 'Un collaborateur ne peut pas être son propre N+1.',
        ];
    }
}
