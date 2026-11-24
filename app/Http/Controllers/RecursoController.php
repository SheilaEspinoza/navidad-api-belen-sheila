<?php
namespace App\Http\Controllers;

use App\Http\Requests\{CantidadRequest, StoreRecursoRequest};
use App\Http\Resources\RecursoResource;
use App\Models\Recurso;
use App\Services\RecursoService;
use Illuminate\Http\Request;

class RecursoController extends Controller
{
    public function __construct(private RecursoService $svc)
    {
    }

    public function index(Request $request)
    {
        return RecursoResource::collection($this->svc->listar($request->query('categoria'), $request->query('estado')));
    }

    public function show(Recurso $recurso)
    {
        return new RecursoResource($recurso);
    }

    public function store(StoreRecursoRequest $request)
    {
        return (new RecursoResource($this->svc->crear($request->validated())))->response()->setStatusCode(201);
    }

    public function consumo(CantidadRequest $request, Recurso $recurso)
    {
        return new RecursoResource($this->svc->consumir($recurso, $request->integer('cantidad')));
    }

    public function reabastecimiento(CantidadRequest $request, Recurso $recurso)
    {
        [$pendiente, $r] = $this->svc->reabastecer($recurso, $request->integer('cantidad'));

        if ($pendiente) {
            return response()->json([
                'mensaje' => 'Mercado de Belén no disponible; reabastecimiento pendiente',
                'recurso' => new RecursoResource($r),
            ], 202);
        }
        return new RecursoResource($r);
    }

    public function destroy(Recurso $recurso)
    {
        $this->svc->eliminar($recurso);
        return response()->noContent();
    }
}