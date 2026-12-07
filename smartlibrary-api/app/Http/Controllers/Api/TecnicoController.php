<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TecnicoResource;
use App\Models\Tecnico;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class TecnicoController extends Controller
{
    /**
     * Listar técnicos registrados.
     *
     * Obtiene el listado de técnicos del taller con soporte de búsqueda por nombre, apellido, especialidad, correo o ID y control de límite.
     *
     * @response array{estado: string, total: int, datos: \App\Http\Resources\TecnicoResource[]}
     */
    public function index(Request $request): JsonResponse
    {
        $query = Tecnico::query();

        if ($request->filled('search')) {
            $criterio = trim((string) $request->input('search'));

            $query->where(function ($subQuery) use ($criterio) {
                $subQuery->where('nombre', 'LIKE', "%{$criterio}%")
                         ->orWhere('apellido', 'LIKE', "%{$criterio}%")
                         ->orWhere('especialidad', 'LIKE', "%{$criterio}%")
                         ->orWhere('correo', 'LIKE', "%{$criterio}%")
                         ->orWhere('id', $criterio);
            });
        }

        $limit = max(1, min((int) $request->integer('limit', 20), 100));

        $tecnicos = $query->orderBy('id', 'desc')
                          ->take($limit)
                          ->get();

        return response()->json([
            'estado' => 'exito',
            'total'  => $tecnicos->count(),
            'datos'  => TecnicoResource::collection($tecnicos),
        ], Response::HTTP_OK);
    }

    /**
     * Mostrar un técnico específico.
     *
     * Obtiene y devuelve los detalles de un técnico registrado mediante su identificador.
     *
     * @response 200 array{estado: string, mensaje: string, datos: \App\Http\Resources\TecnicoResource}
     * @response 404 array{estado: string, mensaje: string, datos: null}
     */
    public function show(string $id): JsonResponse
    {
        $tecnico = Tecnico::find($id);

        if (!$tecnico) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "El técnico con identificador '{$id}' no fue localizado en el sistema.",
                'datos'   => null,
            ], 404);
        }

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Técnico localizado correctamente.',
            'datos'   => new TecnicoResource($tecnico),
        ], 200);
    }

    /**
     * Registrar un nuevo técnico.
     *
     * Crea un registro en la tabla tecnicos validando unicidad de correo, asignando rol y encriptando la contraseña.
     *
     * @status 201
     * @response array{estado: string, mensaje: string, datos: \App\Http\Resources\TecnicoResource}
     */
    public function store(Request $request): JsonResponse
    {
        $validados = $request->validate([
            'nombre'       => ['required', 'string', 'max:50'],
            'apellido'     => ['required', 'string', 'max:50'],
            'especialidad' => ['nullable', 'string', 'max:80'],
            'telefono'     => ['nullable', 'string', 'max:20'],
            'correo'       => ['required', 'email', 'max:100', 'unique:tecnicos,correo'],
            'password'     => ['required', 'string', 'min:6'],
            'rol'          => ['required', Rule::in(['Administrador', 'Tecnico'])],
            'es_activo'    => ['sometimes', 'boolean'],
        ], [
            'nombre.required'   => 'El nombre del técnico es obligatorio.',
            'apellido.required' => 'El apellido del técnico es obligatorio.',
            'correo.unique'     => 'Este correo ya se encuentra registrado en el sistema.',
            'rol.in'            => 'El rol debe ser Administrador o Tecnico.',
        ]);

        $validados['password']  = Hash::make($validados['password']);
        $validados['es_activo'] = $validados['es_activo'] ?? true;

        $tecnico = Tecnico::create($validados);

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Técnico registrado satisfactoriamente.',
            'datos'   => new TecnicoResource($tecnico),
        ], 201);
    }

    /**
     * Actualizar un técnico existente.
     *
     * Modifica los datos de un técnico específico ignorando la colisión de su propio correo y devuelve el registro actualizado.
     *
     * @response 200 array{estado: string, mensaje: string, datos: \App\Http\Resources\TecnicoResource}
     * @response 404 array{estado: string, mensaje: string, datos: null}
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tecnico = Tecnico::find($id);

        if (!$tecnico) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede editar: el técnico con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $validados = $request->validate([
            'nombre'       => ['required', 'string', 'max:50'],
            'apellido'     => ['required', 'string', 'max:50'],
            'especialidad' => ['nullable', 'string', 'max:80'],
            'telefono'     => ['nullable', 'string', 'max:20'],
            'correo'       => [
                'required',
                'email',
                'max:100',
                Rule::unique('tecnicos', 'correo')->ignore($id, 'id'),
            ],
            'password'     => ['nullable', 'string', 'min:6'],
            'rol'          => ['required', Rule::in(['Administrador', 'Tecnico'])],
            'es_activo'    => ['sometimes', 'boolean'],
        ], [
            'correo.unique' => 'Este correo ya está asignado a otro técnico registrado.',
            'rol.in'        => 'El rol debe ser Administrador o Tecnico.',
        ]);

        if (!empty($validados['password'])) {
            $validados['password'] = Hash::make($validados['password']);
        } else {
            unset($validados['password']);
        }

        $tecnico->update($validados);

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Técnico actualizado satisfactoriamente.',
            'datos'   => new TecnicoResource($tecnico),
        ], 200);
    }

    /**
     * Eliminar un técnico.
     *
     * Elimina de forma física un técnico del sistema mediante su identificador.
     *
     * @response 200 array{estado: string, mensaje: string, datos: null}
     * @response 404 array{estado: string, mensaje: string, datos: null}
     */
    public function destroy(string $id): JsonResponse
    {
        $tecnico = Tecnico::find($id);

        if (!$tecnico) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede eliminar: el técnico con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $nombreCompleto = "{$tecnico->nombre} {$tecnico->apellido}";
        $tecnico->delete();

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => "El técnico '{$nombreCompleto}' fue eliminado físicamente del sistema.",
            'datos'   => null,
        ], 200);
    }
}