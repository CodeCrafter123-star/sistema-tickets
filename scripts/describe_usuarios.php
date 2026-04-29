<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$results = $app['db']->select('DESCRIBE usuarios');
foreach ($results as $r) {
    echo $r->Field . '|' . $r->Type . PHP_EOL;
}
