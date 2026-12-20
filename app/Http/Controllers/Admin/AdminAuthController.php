<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminAuthController extends Controller
{
    // Menampilkan halaman login admin
    public function login()
    {
        if (session('admin_login')) {
            return redirect()->route('admin.dashboard');
        }

        return view('Admin.login');
    }

    // Memproses login admin
    public function authenticate(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $email = strtolower(trim($request->email));

        // Memeriksa email dan password admin
        $user = User::whereRaw('LOWER(email) = ?', [$email])
            ->where('role', 'admin')
            ->first();

        // Memeriksa akun dan password
        if (
            !$user ||
            !Hash::check($request->password, $user->password)
        ) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Email atau password salah.',
                ]);
        }

        // Bersihkan sesi role lain (EO / Panitia) sebelum membuat session login admin
        Auth::logout();
        $request->session()->forget([
            'eo_login',
            'eo_user_id',
            'eo_nama',
            'eo_email',
            'eo_otp_verified',
            'eo_otp_hash',
            'eo_otp_expires_at',
            'panitia_user_id',
        ]);

        // Membuat session login baru
        $request->session()->regenerate();

        session([
            'admin_login' => true,
            'admin_id' => $user->id,
            'admin_name' => $user->name,
            'admin_email' => $user->email,
        ]);

        return redirect()
            ->route('admin.dashboard');
    }

    // Logout Admin
    public function logout(Request $request)
    {
        $request->session()->forget([
            'admin_login',
            'admin_id',
            'admin_name',
            'admin_email',
        ]);

        $request->session()->regenerateToken();

        return redirect()
            ->route('home');
    }
}
