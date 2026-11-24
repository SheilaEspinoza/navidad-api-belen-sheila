<?php
namespace App\Http\Requests;

use App\Enums\Categoria;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRecursoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre' => 'required|string|min:2|max:60',
            'categoria' => ['required', Rule::enum(Categoria::class)],
            'cantidad' => 'required|integer|min:0',
            'stockMinimo' => 'required|integer|min:1',
        ];
    }
}