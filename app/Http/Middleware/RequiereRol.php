<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RequiereRol
{
    public function handle(Request $request, Closure $next, string $rol)
    {
        if ($request->user()?->rol !== $rol) {
            return response()->json([
                'codigo' => 'ROL_INSUFICIENTE',
                'mensaje' => 'Rol insuficiente',
                'detalles' => [],
                'timestamp' => now()->utc()->toIso8601ZuluString(),
                'ruta' => '/' . $request->path(),
            ], 403);
        }
        return $next($request);
    }
}