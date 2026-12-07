<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ReparacionResource;
use App\Models\Reparacion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ReparacionController extends Controller
{

    /**
     * Listar registros de [Entidad].
     *
     * Obtiene el listado de [entidad] registrados con soporte de búsqueda y límite de resultados.
     *
     * @response array{estado: string, total: int, datos: \App\Http\Resources\[Entidad]Resource[]}
     */
    public function index(Request $request): JsonResponse
    {
        $query = Reparacion::with(['equipo', 'tecnico']);

        if ($request->filled('search')) {
            $criterio = trim((string) $request->input('search'));

            $query->where(function ($subQuery) use ($criterio) {
                $subQuery->where('diagnostico', 'LIKE', "%{$criterio}%")
                         ->orWhere('estado', 'LIKE', "%{$criterio}%")
                         ->orWhere('id', $criterio);
            });
        }

        $limit = max(1, min((int) $request->integer('limit', 20), 100));

        $reparaciones = $query->orderBy('id', 'desc')
                              ->take($limit)
                              ->get();

        return response()->json([
            'estado' => 'exito',
            'total'  => $reparaciones->count(),
            'datos'  => ReparacionResource::collection($reparaciones),
        ], Response::HTTP_OK);
    }


    /**
     * Mostrar un registro específico de [Entidad].
     *
     * Obtiene y devuelve los detalles de un registro mediante su identificador.
     *
     * @response 200 array{estado: string, mensaje: string, datos: \App\Http\Resources\[Entidad]Resource}
     * @response 404 array{estado: string, mensaje: string, datos: null}
     */
    public function show(string $id): JsonResponse
    {
        $reparacion = Reparacion::with(['equipo', 'tecnico'])->find($id);

        if (!$reparacion) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "La reparación con identificador '{$id}' no fue localizada en el sistema.",
                'datos'   => null,
            ], 404);
        }

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Reparación localizada correctamente.',
            'datos'   => new ReparacionResource($reparacion),
        ], 200);
    }


    /**
     * Registrar un nuevo elemento en [Entidad].
     *
     * Valida los datos de entrada, crea el registro en la base de datos y devuelve el recurso formateado.
     *
     * @status 201
     * @response array{estado: string, mensaje: string, datos: \App\Http\Resources\[Entidad]Resource}
     */
    public function store(Request $request): JsonResponse
    {
        $validados = $request->validate([
            'equipo_id'     => ['required', 'integer', 'exists:equipos,id'],
            'tecnico_id'    => ['required', 'integer', 'exists:tecnicos,id'],
            'diagnostico'   => ['required', 'string', 'max:500'],
            'estado'        => ['required', Rule::in(['Pendiente', 'En proceso', 'Completado', 'Entregado'])],
            'costo_total'   => ['nullable', 'numeric', 'min:0'],
            'fecha_ingreso' => ['nullable', 'date'],
            'fecha_entrega' => ['nullable', 'date', 'after_or_equal:fecha_ingreso'],
        ], [
            'equipo_id.exists'  => 'El equipo seleccionado no existe en el sistema.',
            'tecnico_id.exists' => 'El técnico seleccionado no existe en el sistema.',
            'estado.in'         => 'El estado debe ser: Pendiente, En proceso, Completado o Entregado.',
        ]);

        $reparacion = Reparacion::create($validados);
        $reparacion->load(['equipo', 'tecnico']);

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Reparación registrada satisfactoriamente.',
            'datos'   => new ReparacionResource($reparacion),
        ], 201);
    }


    /**
     * Actualizar un registro existente en [Entidad].
     *
     * Modifica los datos de un registro específico y devuelve la entidad actualizada.
     *
     * @response 200 array{estado: string, mensaje: string, datos: \App\Http\Resources\[Entidad]Resource}
     * @response 404 array{estado: string, mensaje: string, datos: null}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $reparacion = Reparacion::find($id);

        if (!$reparacion) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede editar: la reparación con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $validados = $request->validate([
            'equipo_id'     => ['required', 'integer', 'exists:equipos,id'],
            'tecnico_id'    => ['required', 'integer', 'exists:tecnicos,id'],
            'diagnostico'   => ['required', 'string', 'max:500'],
            'estado'        => ['required', Rule::in(['Pendiente', 'En proceso', 'Completado', 'Entregado'])],
            'costo_total'   => ['nullable', 'numeric', 'min:0'],
            'fecha_ingreso' => ['nullable', 'date'],
            'fecha_entrega' => ['nullable', 'date', 'after_or_equal:fecha_ingreso'],
        ], [
            'equipo_id.exists'  => 'El equipo seleccionado no existe en el sistema.',
            'tecnico_id.exists' => 'El técnico seleccionado no existe en el sistema.',
            'estado.in'         => 'El estado debe ser: Pendiente, En proceso, Completado o Entregado.',
        ]);

        $reparacion->update($validados);
        $reparacion->load(['equipo', 'tecnico']);

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Reparación actualizada satisfactoriamente.',
            'datos'   => new ReparacionResource($reparacion),
        ], 200);
    }


    /**
     * Eliminar un registro de [Entidad].
     *
     * Elimina físicamente un registro del sistema mediante su identificador.
     *
     * @response 200 array{estado: string, mensaje: string, datos: null}
     * @response 404 array{estado: string, mensaje: string, datos: null}
     */
    public function destroy(string $id): JsonResponse
    {
        $reparacion = Reparacion::find($id);

        if (!$reparacion) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede eliminar: la reparación con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $reparacion->delete();

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => "La reparación #{$id} fue eliminada físicamente del sistema.",
            'datos'   => null,
        ], 200);
    }
}