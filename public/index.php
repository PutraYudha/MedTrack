<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Core/bootstrap.php';
$router = require dirname(__DIR__) . '/routes/web.php';
$router->dispatch();
