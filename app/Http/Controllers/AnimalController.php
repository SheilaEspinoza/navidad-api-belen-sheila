<?php
namespace App\Http\Controllers;

use App\Http\Requests\StoreAnimalRequest;
use App\Http\Resources\AnimalResource;
use App\Models\Animal;
use App\Services\AnimalService;
use Illuminate\Http\Request;

class AnimalController extends Controller
{
    public function __construct(private AnimalService $svc)
    {
    }

    public function index(Request $request)
    {
        return AnimalResource::collection($this->svc->listar($request->query('especie')));
    }

    public function store(StoreAnimalRequest $request)
    {
        return (new AnimalResource($this->svc->crear($request->validated())))->response()->setStatusCode(201);
    }

    public function alimentacion(Animal $animal)
    {
        return new AnimalResource($this->svc->alimentar($animal));
    }
}