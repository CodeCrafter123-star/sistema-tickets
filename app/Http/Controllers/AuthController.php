<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'nombre_usuario' => 'required',
            'password' => 'required',
        ]);

        $user = User::where('nombre_usuario', $request->nombre_usuario)->first();

        if ($user) {
            $stored = $user->password;
            $isBcrypt = is_string($stored) && preg_match('/^\$2[aby]\$/', $stored);

            $passwordMatches = false;

            if ($isBcrypt) {
                try {
                    $passwordMatches = Hash::check($request->password, $stored);
                } catch (\Exception $e) {
                    $passwordMatches = false;
                }
            } else {
                // contraseña en texto plano en la DB
                $passwordMatches = $request->password === $stored;
            }

            if ($passwordMatches) {
                // Si estaba en texto plano, rehashearla ahora
                if (!$isBcrypt) {
                    $user->password = Hash::make($request->password);
                    $user->save();
                }

                Auth::login($user);
                $request->session()->regenerate();

                // Redirigir según rol
                $rol = strtolower($user->rol);
                if (in_array($rol, ['admin', 'secretaria'])) {
                    return redirect()->intended('/dashboard');
                }

                if ($rol === 'pantalla') {
                    return redirect()->intended('/pantalla');
                }

                if ($rol === 'tecnico' || $rol === 'soporte') {
                    return redirect()->intended('/tickets');
                }

                // Por defecto: usuario normal
                return redirect()->intended('/formulario');
            }

            return back()->with('error', 'Usuario o contraseña incorrectos.')->withInput();
        }

        return back()->with('error', 'Usuario o contraseña incorrectos.')->withInput();
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}