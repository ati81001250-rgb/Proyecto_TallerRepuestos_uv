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