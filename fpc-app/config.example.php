<?php
// Copia este archivo como config.php FUERA de public_html (p. ej. ~/fpc-app/config.php)
// y rellena los valores. config.php nunca se sube al repositorio.
return [
    'entorno'   => 'produccion',             // 'produccion' | 'desarrollo'
    'url_sitio' => 'https://fpadelceuta.com', // sin barra final

    'db' => [
        'dsn'      => 'mysql:host=localhost;dbname=CAMBIAR_fpc;charset=utf8mb4',
        'usuario'  => 'CAMBIAR_fpc_app', // usuario con SELECT, INSERT, UPDATE, DELETE solo sobre esta BBDD
        'clave'    => 'CAMBIAR',
    ],

    'correo' => [
        'remitente'        => 'no-responder@fpadelceuta.com',
        'nombre_remitente' => 'Federación de Pádel de Ceuta',
        'responder_a'      => 'presidencia@fpadelceuta.com',
    ],

    // TPV Virtual Cyberpac (Comercia / Redsys). 'pruebas' usa sis-t.redsys.es.
    'redsys' => [
        'entorno'   => 'pruebas',              // 'pruebas' | 'real'
        'comercio'  => '369677216',
        'terminal'  => '1',
        'moneda'    => '978',
        'clave'     => 'CAMBIAR',              // clave secreta SHA256 del terminal
        'nombre_comercio' => 'FEDERACION PADEL CEUTA',
    ],
];
