<?php
namespace App\Services;

use App\Adapters\MercadoBelenAdapter;
use App\Exceptions\{MercadoNoDisponibleException, ReglaNegocioException};
use App\Models\Recurso;
use Illuminate\Support\Facades\{DB, Log};

class RecursoService
{
    public function __construct(private MercadoBelenAdapter $mercado)
    {
    }

    public function listar(?string $categoria, ?string $estado)
    {
        return Recurso::query()
            ->when($categoria, fn($q) => $q->where('categoria', $categoria))
            ->when($estado, fn($q) => $q->where('estado', $estado))
            ->get();
    }

    public function crear(array $d): Recurso
    {
        $nombre = trim($d['nombre']);
        if (Recurso::whereRaw('lower(nombre) = ?', [mb_strtolower($nombre)])->exists()) {
            throw new ReglaNegocioException('Ya existe un recurso con ese nombre', 409);
        }
        $r = new Recurso([
            'nombre' => $nombre,
            'categoria' => $d['categoria'],
            'cantidad' => $d['cantidad'],
            'stock_minimo' => $d['stockMinimo'],
        ]);
        $r->recalcularEstado();
        $r->save();
        return $r;
    }

    /** Reglas 1 y 2 */
    public function consumir(Recurso $recurso, int $n): Recurso
    {
        return DB::transaction(function () use ($recurso, $n) {
            $r = Recurso::lockForUpdate()->findOrFail($recurso->id);
            if ($r->cantidad - $n < 0) {
                throw new ReglaNegocioException('El consumo dejaría la cantidad en negativo', 409);
            }
            $r->cantidad -= $n;
            $r->recalcularEstado();
            $r->save();
            return $r;
        });
    }

    /** Regla 5 + fallo del SOAP. Devuelve [pendiente, recurso] */
    public function reabastecer(Recurso $r, int $n): array
    {
        try {
            $resultado = $this->mercado->consultarExistencias($r->categoria->value, $n);
        } catch (MercadoNoDisponibleException $e) {
            // ← PUNTO DE MANEJO DEL FALLO: Fault / timeout / conexión rechazada
            Log::warning('Mercado de Belén no disponible: ' . $e->getMessage());
            $r->cantidad_pendiente = $n;
            $r->recalcularEstado();
            $r->save();
            return [true, $r];
        }

        if ($resultado === 'SIN_EXISTENCIAS') {
            throw new ReglaNegocioException('El Mercado de Belén no tiene existencias', 422);
        }

        $r->cantidad += $n;
        $r->cantidad_pendiente = null;
        $r->recalcularEstado();
        $r->save();
        return [false, $r];
    }

    /** Regla 6 */
    public function eliminar(Recurso $r): void
    {
        if ($r->cantidad > 0) {
            throw new ReglaNegocioException('No se puede eliminar un recurso con cantidad > 0', 409);
        }
        $r->delete();
    }
}