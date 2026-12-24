<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdatePinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'pin' => ['required', 'digits_between:4,8', 'confirmed'],
            'pin_confirmation' => ['required'],
        ];

        if ($this->user()?->hasPin()) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $pin = (string) $this->input('pin');
            if ($pin !== '' && preg_match('/^(\d)\1+$/', $pin)) {
                $validator->errors()->add('pin', 'Le code PIN ne doit pas être une suite de chiffres identiques.');
            }
            if (in_array($pin, ['1234', '0000', '1111', '1212', '4321'], true)) {
                $validator->errors()->add('pin', 'Ce code PIN est trop faible.');
            }
        });
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pin.required' => 'Le code PIN est obligatoire.',
            'pin.digits_between' => 'Le code PIN doit contenir entre 4 et 8 chiffres.',
            'pin.confirmed' => 'La confirmation du code PIN ne correspond pas.',
            'current_password.required' => 'Le mot de passe actuel est requis pour modifier le PIN.',
            'current_password.current_password' => 'Le mot de passe actuel est incorrect.',
        ];
    }
}
