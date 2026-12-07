<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class Tecnico extends Authenticatable implements JWTSubject
{
    use Notifiable;

    protected $table = 'tecnicos';

    protected $fillable = [
        'nombre',
        'apellido',
        'especialidad',
        'telefono',
        'correo',
        'password',
        'rol',
        'es_activo',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password'  => 'hashed',
            'es_activo' => 'boolean',
        ];
    }

    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims(): array
    {
        return [
            'rol' => $this->rol,
        ];
    }
}