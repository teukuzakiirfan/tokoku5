<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        // Tombol akun demo dibaca dari database (bukan ditulis manual) dan hanya tampil saat APP_DEBUG=true.
        $demoUsers = config('app.debug')
            ? User::orderBy('role')->orderBy('name')->get(['name', 'username', 'role', 'status'])
            : collect();

        return view('auth.login', [
            'demoUsers' => $demoUsers,
            'demoPassword' => config('app.debug') ? config('tokoku.demo_password') : null,
        ]);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('username', $data['username'])->first();

        if ($user && ! $user->isAktif() && Hash::check($data['password'], $user->password)) {
            return back()->withInput($request->only('username'))
                ->withErrors(['username' => 'Akun ini dinonaktifkan. Hubungi admin.']);
        }

        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password'], 'status' => 'aktif'], $request->boolean('remember'))) {
            return back()->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password salah.']);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('pos'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
