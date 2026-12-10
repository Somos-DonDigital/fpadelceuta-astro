<?php
declare(strict_types=1);

namespace Fpc;

/** Error controlado que se devuelve al cliente con su código HTTP. */
final class ErrorHttp extends \RuntimeException
{
    public function __construct(public readonly int $estado, string $mensaje)
    {
        parent::__construct($mensaje);
    }
}
