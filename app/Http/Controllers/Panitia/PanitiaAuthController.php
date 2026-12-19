<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PanitiaAuthController extends Controller
{
    // Menampilkan halaman form login
    public function showLogin()
    {
        if (Auth::check() && Auth::user()->role === 'panitia') {
            return redirect()->route('panitia.scan.index');
        }

        return view('EO.Panitia.login');
    }

    // Memproses autentikasi login panitia
    public function authenticate(Request $request)
    {
        $credentials = $request->validate([
            'email'    => 'required|email',
            'password' => 'required|string',
        ]);

        $user = \App\Models\User::where('email', $credentials['email'])
            ->where('role', 'panitia')
            ->first();

        if (!$user || !\Illuminate\Support\Facades\Hash::check($credentials['password'], $user->password)) {
            return back()->withInput($request->only('email'))->with('error', 'Email atau password panitia salah.');
        }

        if ($user->status !== 'active') {
            return back()->with('error', 'Akun panitia dinonaktifkan oleh EO.');
        }

        // Bersihkan sisa session role lain agar tidak bentrok
        session()->forget(['eo_login', 'eo_user_id', 'eo_nama', 'eo_email', 'admin_login', 'admin_user_id']);
        $request->session()->regenerate();

        \Illuminate\Support\Facades\Auth::login($user);

        return redirect()->route('panitia.scan.index');
    }

    // Memproses proses logout
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('panitia.login');
    }
}
