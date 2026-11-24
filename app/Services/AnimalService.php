<?php
namespace App\Services;

use App\Enums\Categoria;
use App\Exceptions\ReglaNegocioException;
use App\Models\{Animal, Recurso};
use Illuminate\Support\Facades\DB;

class AnimalService
{
    public function __construct(private RecursoService $recursos)
    {
    }

    public function listar(?string $especie)
    {
        return Animal::query()->when($especie, fn($q) => $q->where('especie', $especie))->get();
    }

    public function crear(array $d): Animal
    {
        return Animal::create([
            'nombre' => trim($d['nombre']),
            'especie' => $d['especie'],
            'racion_diaria' => $d['racionDiaria'],
        ]);
    }

    /** Reglas 3 y 4 */
    public function alimentar(Animal $animal): Animal
    {
        if ($animal->ultima_alimentacion?->isToday()) {
            throw new ReglaNegocioException('El animal ya fue alimentado hoy', 422);   // Regla 4
        }

        return DB::transaction(function () use ($animal) {
            $alimento = Recurso::where('categoria', Categoria::ALIMENTO_ANIMALES->value)->lockForUpdate()->first();

            if (!$alimento || $alimento->cantidad < $animal->racion_diaria) {
                throw new ReglaNegocioException('Alimento insuficiente', 409);         // Regla 3: no se descuenta nada
            }
            $this->recursos->consumir($alimento, $animal->racion_diaria);
            $animal->ultima_alimentacion = now()->toDateString();
            $animal->save();
            return $animal;
        });
    }
}