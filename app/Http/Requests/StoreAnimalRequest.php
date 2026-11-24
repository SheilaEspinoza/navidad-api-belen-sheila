<?php
namespace App\Http\Requests;

use App\Enums\Especie;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => 'required|string|max:100',
            'especie' => ['required', Rule::enum(Especie::class)],
            'racionDiaria' => 'required|integer|between:1,10',
        ];
    }
}