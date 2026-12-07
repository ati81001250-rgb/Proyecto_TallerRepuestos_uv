<?php

return [
    /*
     * Rutas de la API habilitadas para acceso cruzado (CORS).
     */
    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    /*
     * Métodos HTTP permitidos (GET, POST, PUT, PATCH, DELETE, OPTIONS).
     */
    'allowed_methods' => ['*'],

    /*
     * Orígenes permitidos (Cliente Web en puerto 8000).
     */
    'allowed_origins' => ['http://localhost:8000', 'http://127.0.0.1:8000'],

    'allowed_origins_patterns' => [],

    /*
     * Cabeceras HTTP permitidas (crucial para Content-Type, Accept y Authorization: Bearer).
     */
    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => false,
];
