<?php

use App\Exceptions\ReglaNegocioException;
use App\Http\Middleware\RequiereRol;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['rol' => RequiereRol::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(fn($request, $e) => $request->is('api/*'));

        $err = fn($request, string $codigo, string $mensaje, int $status, array $detalles = []) =>
            response()->json([
                'codigo' => $codigo,
                'mensaje' => $mensaje,
                'detalles' => $detalles,
                'timestamp' => now()->utc()->toIso8601ZuluString(),
                'ruta' => '/' . $request->path(),
            ], $status);

        $exceptions->render(fn(ValidationException $e, $request) =>
            $err($request, 'DATOS_INVALIDOS', 'Datos inválidos', 400, $e->errors()));

        $exceptions->render(fn(AuthenticationException $e, $request) =>
            $err($request, 'NO_AUTENTICADO', 'No autenticado', 401));

        $exceptions->render(fn(ModelNotFoundException|NotFoundHttpException $e, $request) =>
            $err($request, 'NO_ENCONTRADO', 'Recurso no encontrado', 404));

        $exceptions->render(fn(ReglaNegocioException $e, $request) =>
            $err(
                $request,
                $e->status === 409 ? 'CONFLICTO_ESTADO' : 'REGLA_NEGOCIO',
                $e->getMessage(),
                $e->status
            ));
    })->create();