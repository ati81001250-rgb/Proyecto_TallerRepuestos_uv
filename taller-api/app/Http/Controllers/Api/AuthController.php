<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TecnicoResource;
use App\Models\Tecnico;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    private const ROL_USUARIO_ESTANDAR = 'Tecnico';

    /**
     * Registrar un nuevo técnico y emitir token JWT.
     *
     * Permite el autoregistro público de un técnico en el sistema asignando el rol estándar por defecto, encriptando la contraseña y devolviendo el token de acceso inmediato.
     *
     * @status 201
     * @response 201 array{estado: string, mensaje: string, access_token: string, token_type: string, expires_in: int, tecnico: \App\Http\Resources\TecnicoResource}
     * @response 500 array{estado: string, mensaje: string}
     */
    public function register(Request $request): JsonResponse
    {
        // 1. Validamos únicamente los campos propios de la tabla 'tecnicos' (sin rol ni es_activo)
        $validados = $request->validate([
            'nombre'       => ['required', 'string', 'max:50'],
            'apellido'     => ['required', 'string', 'max:50'],
            'especialidad' => ['nullable', 'string', 'max:80'],
            'telefono'     => ['nullable', 'string', 'max:20'],
            'correo'       => ['required', 'string', 'email', 'max:100', 'unique:tecnicos,correo'],
            'clave'        => ['required', 'string', 'min:6'],
        ], [
            'nombre.required'   => 'El nombre es obligatorio.',
            'apellido.required' => 'El apellido es obligatorio.',
            'correo.unique'     => 'El correo electrónico ya está en uso.',
            'correo.email'      => 'El formato del correo electrónico no es válido.',
            'clave.min'         => 'La contraseña debe tener al menos 6 caracteres.',
        ]);

        try {
            // 2. Inserción directa en 'tecnicos' (no requiere DB::transaction al ser una sola tabla)
            $tecnico = Tecnico::create([
                'nombre'       => $validados['nombre'],
                'apellido'     => $validados['apellido'],
                'especialidad' => $validados['especialidad'] ?? null,
                'telefono'     => $validados['telefono'] ?? null,
                'correo'       => $validados['correo'],
                'password'     => Hash::make($validados['clave']),
                'rol'          => self::ROL_USUARIO_ESTANDAR, // Rol fijo asignado por el servidor
                'es_activo'    => 1,
            ]);

            // 3. Emisión inmediata del Token JWT
            $token = auth('api')->attempt([
                'correo'   => $validados['correo'],
                'password' => $validados['clave'],
            ]);

            return response()->json([
                'estado'       => 'exito',
                'mensaje'      => 'Técnico registrado y autenticado satisfactoriamente.',
                'access_token' => $token,
                'token_type'   => 'bearer',
                'expires_in'   => (int) config('jwt.ttl') * 60,
                'tecnico'      => new TecnicoResource($tecnico),
            ], Response::HTTP_CREATED);

        } catch (\Throwable $e) {
            Log::error('Error en AuthController@register (Tabla Única): ' . $e->getMessage());

            return response()->json([
                'estado'  => 'error',
                'mensaje' => 'Fallo crítico al registrar el técnico.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }
    }


    /**
     * Iniciar sesión y obtener token JWT.
     *
     * Autentica a un técnico activo mediante su correo y clave, devolviendo el token Bearer junto con su perfil y permisos asignados.
     *
     * @response 200 array{estado: string, access_token: string, token_type: string, expires_in: int, tecnico: \App\Http\Resources\TecnicoResource, permisos: string[]}
     * @response 401 array{estado: string, mensaje: string}
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'correo' => ['required', 'email'],
            'clave'  => ['required', 'string'],
        ]);

        $credenciales = [
            'correo'    => $request->input('correo'),
            'password'  => $request->input('clave'),
            'es_activo' => 1,
        ];

        if (! ($token = auth('api')->attempt($credenciales))) {
            return response()->json([
                'estado'  => 'error',
                'mensaje' => 'Correo, contraseña incorrectos o técnico inactivo.',
            ], 401);
        }

        /** @var Tecnico $tecnico */
        $tecnico = auth('api')->user();

        $permisos = match ($tecnico->rol) {
            'Administrador' => [
                'tecnicos.gestionar',
                'clientes.gestionar',
                'equipos.gestionar',
                'reparaciones.gestionar',
                'repuestos.gestionar',
            ],
            'Tecnico' => [
                'equipos.consultar',
                'reparaciones.gestionar',
                'repuestos.consultar',
            ],
            default => [
                'reparaciones.consultar',
            ],
        };

        return response()->json([
            'estado'       => 'exito',
            'access_token' => $token,
            'token_type'   => 'bearer',
            'expires_in'   => (int) config('jwt.ttl') * 60,
            'usuario'      => [
                'id'           => $tecnico->id,
                'nombre'       => $tecnico->nombre,
                'apellido'     => $tecnico->apellido,
                'especialidad' => $tecnico->especialidad,
                'telefono'     => $tecnico->telefono,
                'correo'       => $tecnico->correo,
                'rol'          => $tecnico->rol,
                'permisos'     => $permisos,
            ],
        ], 200);
    }

    /**
     * Obtener perfil del técnico autenticado.
     *
     * Devuelve los datos actualizados del técnico dueño del token JWT enviado en la cabecera Authorization.
     *
     * @response 200 array{estado: string, tecnico: \App\Http\Resources\TecnicoResource}
     * @response 401 array{estado: string, mensaje: string}
     */
    public function me(): JsonResponse
    {
        /** @var Tecnico $tecnico */
        $tecnico = auth('api')->user();

        return response()->json([
            'estado'  => 'exito',
            'tecnico' => new TecnicoResource($tecnico),
        ], Response::HTTP_OK);
    }

    /**
     * Cerrar sesión e invalidar token JWT.
     *
     * Revoca el token Bearer actual agregándolo a la lista negra para impedir futuras peticiones con esa credencial.
     *
     * @response 200 array{estado: string, mensaje: string}
     * @response 401 array{estado: string, mensaje: string}
     */
    public function logout(): JsonResponse
    {
        auth('api')->logout();

        return response()->json([
            'estado'  => 'exito',
            'mensaje' => 'Sesión cerrada correctamente. El token ha sido revocado.',
        ], Response::HTTP_OK);
    }
}