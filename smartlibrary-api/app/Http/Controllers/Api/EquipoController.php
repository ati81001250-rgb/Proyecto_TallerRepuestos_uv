<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EquipoResource;
use App\Models\Equipo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class EquipoController extends Controller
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
        $query = Equipo::with('cliente');

        if ($request->filled('search')) {
            $criterio = trim((string) $request->input('search'));

            $query->where(function ($subQuery) use ($criterio) {
                $subQuery->where('tipo', 'LIKE', "%{$criterio}%")
                         ->orWhere('marca', 'LIKE', "%{$criterio}%")
                         ->orWhere('modelo', 'LIKE', "%{$criterio}%")
                         ->orWhere('numero_serie', 'LIKE', "%{$criterio}%")
                         ->orWhere('id', $criterio);
            });
        }

        $limit = max(1, min((int) $request->integer('limit', 20), 100));

        $equipos = $query->orderBy('id', 'desc')
                         ->take($limit)
                         ->get();

        return response()->json([
            'estado' => 'exito',
            'total'  => $equipos->count(),
            'datos'  => EquipoResource::collection($equipos),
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
        $equipo = Equipo::with('cliente')->find($id);

        if (!$equipo) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "El equipo con identificador '{$id}' no fue localizado en el sistema.",
                'datos'   => null,
            ], 404);
        }

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Equipo localizado correctamente.',
            'datos'   => new EquipoResource($equipo),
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
            'cliente_id'   => ['required', 'integer', 'exists:clientes,id'],
            'tipo'         => ['required', 'string', 'max:50'],
            'marca'        => ['required', 'string', 'max:50'],
            'modelo'       => ['required', 'string', 'max:80'],
            'numero_serie' => ['required', 'string', 'max:80', 'unique:equipos,numero_serie'],
        ], [
            'cliente_id.exists'   => 'El cliente seleccionado no existe en el sistema.',
            'numero_serie.unique' => 'Este número de serie ya se encuentra registrado.',
        ]);

        $equipo = Equipo::create($validados);
        $equipo->load('cliente');

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Equipo registrado satisfactoriamente.',
            'datos'   => new EquipoResource($equipo),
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
        $equipo = Equipo::find($id);

        if (!$equipo) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede editar: el equipo con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $validados = $request->validate([
            'cliente_id'   => ['required', 'integer', 'exists:clientes,id'],
            'tipo'         => ['required', 'string', 'max:50'],
            'marca'        => ['required', 'string', 'max:50'],
            'modelo'       => ['required', 'string', 'max:80'],
            'numero_serie' => [
                'required',
                'string',
                'max:80',
                Rule::unique('equipos', 'numero_serie')->ignore($id, 'id'),
            ],
        ], [
            'cliente_id.exists'   => 'El cliente seleccionado no existe en el sistema.',
            'numero_serie.unique' => 'Este número de serie ya está asignado a otro equipo.',
        ]);

        $equipo->update($validados);
        $equipo->load('cliente');

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Equipo actualizado satisfactoriamente.',
            'datos'   => new EquipoResource($equipo),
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
        $equipo = Equipo::find($id);

        if (!$equipo) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede eliminar: el equipo con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $equipo->delete();

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => "El equipo '{$equipo->marca} {$equipo->modelo}' fue eliminado físicamente del sistema.",
            'datos'   => null,
        ], 200);
    }
}