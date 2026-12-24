<?php

namespace App\Http\Requests\Profils;

use Illuminate\Foundation\Http\FormRequest;

class StoreProfilFormationRequest extends FormRequest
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
            'type' => 'required|in:formation,certificat',
            'intitule' => 'required|string|max:180',
            'organisme' => 'nullable|string|max:180',
            'annee' => 'nullable|integer|min:1950|max:2100',
            'piece' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required' => 'Choisissez une formation ou un certificat.',
            'intitule.required' => 'L’intitulé est obligatoire.',
            'annee.integer' => 'L’année doit être un nombre.',
            'annee.min' => 'L’année n’est pas valide.',
            'annee.max' => 'L’année n’est pas valide.',
            'piece.mimes' => 'La pièce doit être un PDF ou une image JPG ou PNG.',
            'piece.max' => 'La pièce ne doit pas dépasser 5 Mo.',
            'piece.uploaded' => 'La pièce n’a pas pu être envoyée. Le fichier doit faire moins de 5 Mo.',
        ];
    }
}
