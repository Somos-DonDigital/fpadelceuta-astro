<?php
// Único archivo PHP público. Todo el código y la configuración viven fuera de public_html.
require getenv('FPC_APP') ?: dirname(__DIR__, 2) . '/fpc-app/api.php';
