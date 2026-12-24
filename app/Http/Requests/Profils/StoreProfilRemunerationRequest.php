<?php

namespace App\Http\Requests\Profils;

use Illuminate\Foundation\Http\FormRequest;

class StoreProfilRemunerationRequest extends FormRequest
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
            'date_effet' => 'required|date',
            'date_decision' => 'nullable|date',
            'nouveau_brut' => 'required|numeric|min:0',
            'nouveau_net' => 'required|numeric|min:0',
            'motif' => 'required|in:embauche,augmentation,promotion,revision',
            'commentaire' => 'nullable|string|max:2000',
            'piece' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_effet.required' => 'La date d’effet est obligatoire.',
            'nouveau_brut.required' => 'Le salaire brut est obligatoire.',
            'nouveau_net.required' => 'Le salaire net est obligatoire.',
            'motif.required' => 'Le motif est obligatoire.',
            'piece.mimes' => 'La pièce justificative doit être un PDF ou une image JPG ou PNG.',
            'piece.max' => 'La pièce justificative ne doit pas dépasser 5 Mo.',
        ];
    }
}
