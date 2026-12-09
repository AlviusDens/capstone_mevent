<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PanitiaDashboardController extends Controller
{
    /**
     * Menampilkan halaman utama (Dashboard) khusus Panitia.
     */
    public function index()
    {
        $user = Auth::user();
        if (!$user || $user->role !== 'panitia') {
            return redirect()->route('panitia.login')
                ->with('error', 'Silakan login sebagai panitia terlebih dahulu.');
        }

        return view('EO.Panitia.dashboard');
    }
}
