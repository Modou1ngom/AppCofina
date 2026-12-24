<?php

namespace App\Http\Requests\Profils;

use App\Support\ProfilValidation;
use Illuminate\Foundation\Http\FormRequest;

class StoreProfilDocumentsRequest extends FormRequest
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
        return ProfilValidation::piecesDossierRules();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ProfilValidation::piecesDossierMessages();
    }
}
