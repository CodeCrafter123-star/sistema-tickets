<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
use Illuminate\Support\Facades\Hash;

$username = 'admin_soporte';
$password = '12345';
$user = $app['db']->selectOne("SELECT * FROM usuarios WHERE nombre_usuario = ? LIMIT 1", [$username]);
if (!$user) { echo "Usuario no encontrado\n"; exit; }
$stored = $user->password;
if (password_verify($password, $stored) || $password === $stored) {
    echo "Login OK\n";
    if (!password_verify($password, $stored)) {
        // actualizar hash
        $newHash = password_hash($password, PASSWORD_BCRYPT);
        $app['db']->update("UPDATE usuarios SET password = ? WHERE id_usuario = ?", [$newHash, $user->id_usuario]);
        echo "Password rehashed\n";
    }
} else {
    echo "Login FAILED\n";
}
