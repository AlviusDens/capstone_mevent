<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Models\Panitia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PanitiaController extends Controller
{
    public function store(Request $request)
    {
        $eoId = session('eo_user_id');

        if (!session('eo_login') || !$eoId) {
            return redirect()->route('eo.login')
                ->with('error', 'Sesi login EO telah berakhir, silakan login ulang.');
        }

        $request->merge([
            'email' => strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => [
                'required',
                'email',
                'max:255',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (DB::table('users')->whereRaw('LOWER(email) = ?', [strtolower((string) $value)])->exists()) {
                        $fail('Email sudah terdaftar.');
                    }
                },
            ],
            'password' => 'required|string|min:6',
        ]);

        Panitia::tambahPanitia($validated, $eoId);

        return redirect()->back()
            ->with('success', 'Berhasil: Akun panitia baru telah ditambahkan.');
    }

    public function destroy($id)
    {
        $eoId = session('eo_user_id');

        if (!session('eo_login') || !$eoId) {
            return redirect()->route('eo.login')
                ->with('error', 'Sesi login EO telah berakhir, silakan login ulang.');
        }

        $deleted = Panitia::hapusPanitia($id, $eoId);

        if (!$deleted) {
            return redirect()->back()
                ->with('error', 'Gagal: Akun panitia tidak ditemukan atau bukan milik akun EO Anda.');
        }

        return redirect()->back()
            ->with('success', 'Berhasil: Akun panitia telah dihapus.');
    }
}
