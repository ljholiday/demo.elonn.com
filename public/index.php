<?php

declare(strict_types=1);

use App\Http\Request;
use App\Support\Environment;

require dirname(__DIR__) . '/vendor/autoload.php';

define('BASE_PATH', dirname(__DIR__));

Environment::load(BASE_PATH);
$config = require BASE_PATH . '/config/config.php';

$app = new App\Application($config, BASE_PATH);
$app->handle(Request::fromGlobals());
