<?php

namespace App\Http\Requests\Profils;

use Illuminate\Foundation\Http\FormRequest;

class ImportProfilsRequest extends FormRequest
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
            'file' => 'required|mimes:xlsx,xls|max:10240',
        ];
    }
}
