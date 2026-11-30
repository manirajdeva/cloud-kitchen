<?php
declare(strict_types=1);

/*
 * Front controller — the only PHP file reachable from the web.
 */
define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/bootstrap.php';

$router = new App\Core\Router();
require BASE_PATH . '/routes/web.php';

$router->dispatch(App\Core\Request::capture());
