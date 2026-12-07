<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ClienteResource;
use App\Models\Cliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class ClienteController extends Controller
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
        $query = Cliente::query();

        if ($request->filled('search')) {
            $criterio = trim((string) $request->input('search'));

            $query->where(function ($subQuery) use ($criterio) {
                $subQuery->where('nombre', 'LIKE', "%{$criterio}%")
                         ->orWhere('apellido', 'LIKE', "%{$criterio}%")
                         ->orWhere('dni', 'LIKE', "%{$criterio}%")
                         ->orWhere('correo', 'LIKE', "%{$criterio}%")
                         ->orWhere('id', $criterio);
            });
        }

        $limit = max(1, min((int) $request->integer('limit', 20), 100));

        $clientes = $query->orderBy('id', 'desc')
                          ->take($limit)
                          ->get();

        return response()->json([
            'estado' => 'exito',
            'total'  => $clientes->count(),
            'datos'  => ClienteResource::collection($clientes),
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
        $cliente = Cliente::find($id);

        if (!$cliente) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "El cliente con identificador '{$id}' no fue localizado en el sistema.",
                'datos'   => null,
            ], 404);
        }

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Cliente localizado correctamente.',
            'datos'   => new ClienteResource($cliente),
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
            'nombre'    => ['required', 'string', 'max:50'],
            'apellido'  => ['required', 'string', 'max:50'],
            'dni'       => ['nullable', 'string', 'max:15', 'unique:clientes,dni'],
            'telefono'  => ['required', 'string', 'max:20'],
            'correo'    => ['nullable', 'email', 'max:100', 'unique:clientes,correo'],
            'direccion' => ['nullable', 'string', 'max:150'],
        ], [
            'nombre.required'   => 'El nombre del cliente es obligatorio.',
            'apellido.required' => 'El apellido del cliente es obligatorio.',
            'dni.unique'        => 'Este DNI ya se encuentra registrado en el sistema.',
            'correo.unique'     => 'Este correo ya pertenece a otro cliente.',
        ]);

        $cliente = Cliente::create($validados);

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Cliente registrado satisfactoriamente.',
            'datos'   => new ClienteResource($cliente),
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
        $cliente = Cliente::find($id);

        if (!$cliente) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede editar: el cliente con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $validados = $request->validate([
            'nombre'    => ['required', 'string', 'max:50'],
            'apellido'  => ['required', 'string', 'max:50'],
            'dni'       => [
                'nullable',
                'string',
                'max:15',
                Rule::unique('clientes', 'dni')->ignore($id, 'id'),
            ],
            'telefono'  => ['required', 'string', 'max:20'],
            'correo'    => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('clientes', 'correo')->ignore($id, 'id'),
            ],
            'direccion' => ['nullable', 'string', 'max:150'],
        ], [
            'dni.unique'    => 'Este DNI ya está asignado a otro cliente registrado.',
            'correo.unique' => 'Este correo ya está asignado a otro cliente registrado.',
        ]);

        $cliente->update($validados);

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Cliente actualizado satisfactoriamente.',
            'datos'   => new ClienteResource($cliente),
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
        $cliente = Cliente::find($id);

        if (!$cliente) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => "No se puede eliminar: el cliente con identificador '{$id}' no existe.",
                'datos'   => null,
            ], 404);
        }

        $nombreCompleto = "{$cliente->nombre} {$cliente->apellido}";
        $cliente->delete();

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => "El cliente '{$nombreCompleto}' fue eliminado físicamente del sistema.",
            'datos'   => null,
        ], 200);
    }
}