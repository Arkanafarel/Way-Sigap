<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (!Auth::attempt($credentials, (bool) $request->boolean('remember'))) {
            return response()->json([
                'message' => 'Email atau password tidak sesuai.',
            ], 422);
        }

        $user = Auth::user();

        if (!$user || !$user->isAdmin()) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return response()->json([
                'message' => 'Akses ditolak. Akun Anda tidak memiliki hak akses Admin (hanya membaca data publik).',
            ], 403);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json([
            'message' => 'Login Admin berhasil.',
            'authenticated' => true,
            'is_admin' => true,
            'csrf_token' => $request->hasSession() ? $request->session()->token() : csrf_token(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        if ($request->hasSession()) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json([
            'message' => 'Berhasil keluar dari sesi Admin.',
            'authenticated' => false,
            'is_admin' => false,
            'csrf_token' => $request->hasSession() ? $request->session()->token() : csrf_token(),
            'user' => null,
        ]);
    }

    public function me(Request $request)
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'authenticated' => false,
                'is_admin' => false,
                'csrf_token' => $request->hasSession() ? $request->session()->token() : csrf_token(),
                'user' => null,
            ]);
        }

        return response()->json([
            'authenticated' => true,
            'is_admin' => $user->isAdmin(),
            'csrf_token' => $request->hasSession() ? $request->session()->token() : csrf_token(),
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ]);
    }
}
