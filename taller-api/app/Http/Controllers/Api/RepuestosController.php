<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RepuestoResource;
use App\Models\Repuestos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class RepuestosController extends Controller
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
        $query = Repuestos::query();

        if ($request->filled('search')) {
            $criterio = trim((string) $request->input('search'));

            $query->where(function ($subQuery) use ($criterio) {
                $subQuery->where('nombre', 'LIKE', "%{$criterio}%")
                         ->orWhere('descripcion', 'LIKE', "%{$criterio}%")
                         ->orWhere('id', $criterio);
            });
        }

        $limit = max(1, min((int) $request->integer('limit', 20), 100));

        $repuestos = $query->orderBy('id', 'desc')
                           ->take($limit)
                           ->get();

        return response()->json([
            'estado' => 'exito',
            'total'  => $repuestos->count(),
            'datos'  => RepuestoResource::collection($repuestos),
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
        $repuesto = Repuestos::find($id);

        if (!$repuesto) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "El repuesto con identificador '{$id}' no fue localizado en el sistema.",
                'datos'   => null,
            ], 404);
        }

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Repuesto localizado correctamente.',
            'datos'   => new RepuestoResource($repuesto),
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
            'nombre'      => ['required', 'string', 'max:100', 'unique:repuestos,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'stock'       => ['required', 'integer', 'min:0'],
            'precio'      => ['required', 'numeric', 'min:0'],
        ], [
            'nombre.required' => 'El nombre del repuesto es obligatorio.',
            'nombre.unique'   => 'Este repuesto ya se encuentra registrado en el inventario.',
            'stock.min'       => 'El stock no puede ser negativo.',
            'precio.min'      => 'El precio no puede ser negativo.',
        ]);

        $repuesto = Repuestos::create($validados);

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Repuesto registrado satisfactoriamente.',
            'datos'   => new RepuestoResource($repuesto),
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
        $repuesto = Repuestos::find($id);

        if (!$repuesto) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede editar: el repuesto con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $validados = $request->validate([
            'nombre'      => [
                'required',
                'string',
                'max:100',
                Rule::unique('repuestos', 'nombre')->ignore($id, 'id'),
            ],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'stock'       => ['required', 'integer', 'min:0'],
            'precio'      => ['required', 'numeric', 'min:0'],
        ], [
            'nombre.unique' => 'Este nombre ya está asignado a otro repuesto registrado.',
        ]);

        $repuesto->update($validados);

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Repuesto actualizado satisfactoriamente.',
            'datos'   => new RepuestoResource($repuesto),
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
        $repuesto = Repuestos::find($id);

        if (!$repuesto) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede eliminar: el repuesto con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $repuesto->delete();

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => "El repuesto '{$repuesto->nombre}' fue eliminado físicamente del sistema.",
            'datos'   => null,
        ], 200);
    }
}