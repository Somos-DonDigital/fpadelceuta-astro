<?php
declare(strict_types=1);

use Fpc\Controladores\{Acceso, Admin, Jugador, Pagos, Publico};
use Fpc\Enrutador;

$r = new Enrutador();

// Público
$r->add('GET',  '/torneos', [Publico::class, 'torneos']);
$r->add('POST', '/contacto', [Publico::class, 'contacto']);

// Acceso con enlace mágico
$r->add('POST', '/acceso', [Acceso::class, 'solicitar']);
$r->add('POST', '/acceso/verificar', [Acceso::class, 'verificar']);
$r->add('POST', '/acceso/salir', [Acceso::class, 'salir']);
$r->add('GET',  '/yo', [Acceso::class, 'yo']);
$r->add('POST', '/yo/ficha', [Acceso::class, 'elegirFicha']);

// Área de jugador
$r->add('GET',  '/jugador', [Jugador::class, 'panel']);
$r->add('POST', '/jugador/companero', [Jugador::class, 'buscarCompanero']);
$r->add('POST', '/jugador/inscripciones', [Jugador::class, 'inscribir']);
$r->add('POST', '/jugador/inscripciones/{id}/anular', [Jugador::class, 'cancelar']);

// Pagos (TPV)
$r->add('POST', '/pagos', [Pagos::class, 'iniciar']);
$r->add('GET',  '/pagos/{pedido}', [Pagos::class, 'estado']);
$r->add('POST', '/pagos/retorno', [Pagos::class, 'retorno']);
$r->add('POST', '/redsys/notificacion', [Pagos::class, 'notificacion']);

// Administración
$r->add('GET',  '/admin/resumen', [Admin::class, 'resumen']);
$r->add('GET',  '/admin/buscar', [Admin::class, 'buscar']);
$r->add('GET',  '/admin/jugadores/{id}', [Admin::class, 'jugador']);
$r->add('POST', '/admin/jugadores', [Admin::class, 'guardarJugador']);
$r->add('POST', '/admin/jugadores/{id}', [Admin::class, 'guardarJugador']);
$r->add('GET',  '/admin/torneos', [Admin::class, 'torneos']);
$r->add('GET',  '/admin/torneos/{id}', [Admin::class, 'torneo']);
$r->add('POST', '/admin/torneos', [Admin::class, 'guardarTorneo']);
$r->add('POST', '/admin/torneos/{id}', [Admin::class, 'guardarTorneo']);
$r->add('POST', '/admin/inscripciones/{id}/resultado', [Admin::class, 'resultado']);
$r->add('GET',  '/admin/pagos', [Admin::class, 'pagos']);
$r->add('GET',  '/admin/pagos.csv', [Admin::class, 'pagosCsv']);

return $r;
