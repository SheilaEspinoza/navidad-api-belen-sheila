<?php
namespace App\Models;

use App\Enums\{Categoria, EstadoRecurso};
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Recurso extends Model
{
    use HasUuids;

    protected $table = 'recursos';
    protected $fillable = ['nombre', 'categoria', 'cantidad', 'stock_minimo', 'estado', 'cantidad_pendiente'];
    protected $casts = [
        'categoria' => Categoria::class,
        'estado' => EstadoRecurso::class,
        'cantidad' => 'integer',
        'stock_minimo' => 'integer',
        'cantidad_pendiente' => 'integer',
    ];

    /** Regla 1: el estado lo calcula el sistema, nunca el cliente. */
    public function recalcularEstado(): void
    {
        $this->estado = match (true) {
            $this->cantidad_pendiente !== null => EstadoRecurso::REABASTECIMIENTO_PENDIENTE,
            $this->cantidad === 0 => EstadoRecurso::AGOTADO,
            $this->cantidad < $this->stock_minimo => EstadoRecurso::BAJO_STOCK,
            default => EstadoRecurso::DISPONIBLE,
        };
    }
}