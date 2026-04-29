<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
$u = $app['db']->selectOne('SELECT * FROM usuarios LIMIT 1');
if ($u) {
    foreach ((array)$u as $k => $v) {
        echo "$k: $v\n";
    }
} else {
    echo "No hay usuarios\n";
}
