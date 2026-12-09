<?php
declare(strict_types=1);

namespace Fpc;

final class Enrutador
{
    /** @var array<int,array{0:string,1:string,2:callable}> */
    private array $rutas = [];

    public function add(string $metodo, string $patron, callable $accion): void
    {
        // {id} → entero; {pedido} → 12 caracteres alfanuméricos
        $regex = preg_replace(['#\{id\}#', '#\{pedido\}#'], ['(?P<id>\d{1,10})', '(?P<pedido>[0-9A-Za-z]{4,12})'], $patron);
        $this->rutas[] = [$metodo, '#^' . $regex . '$#', $accion];
    }

    public function despachar(Peticion $p): never
    {
        $metodoValido = false;
        foreach ($this->rutas as [$metodo, $regex, $accion]) {
            if (preg_match($regex, $p->ruta, $m)) {
                if ($metodo !== $p->metodo) {
                    $metodoValido = true;
                    continue;
                }
                $p->params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
                $accion($p);
                Respuesta::json(['ok' => true]);
            }
        }
        throw new ErrorHttp($metodoValido ? 405 : 404, $metodoValido ? 'Método no permitido' : 'No encontrado');
    }
}
