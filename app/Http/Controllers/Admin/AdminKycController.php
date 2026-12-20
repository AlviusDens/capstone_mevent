<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrganizerProfile;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use App\Mail\KycApprovedMail;
use App\Mail\KycRejectedMail;

class AdminKycController extends Controller
{
    public function index(Request $request)
    {
        if (!session('admin_login')) {
            return redirect()->route('admin.login');
        }

        $status = $request->query('status');

        if (!in_array($status, ['pending', 'verified', 'rejected'])) {
            $status = null;
        }

        $profiles = OrganizerProfile::getForAdmin($status);

        // Hitung ringkasan seluruh status KYC di organizer_profiles
        $allProfiles = OrganizerProfile::getForAdmin(null);
        $counts = [
            'pending'  => $allProfiles->where('verification_status', 'pending')->count(),
            'verified' => $allProfiles->where('verification_status', 'verified')->count(),
            'rejected' => $allProfiles->where('verification_status', 'rejected')->count(),
        ];

        // Ambil akun EO di tabel users yang statusnya pending namun belum submit berkas KYC
        $incompleteOrganizers = DB::table('users')
            ->leftJoin('organizer_profiles', 'users.id', '=', 'organizer_profiles.user_id')
            ->where('users.role', 'organizer')
            ->whereNull('organizer_profiles.id')
            ->select('users.id', 'users.name', 'users.email', 'users.status')
            ->orderByDesc('users.id')
            ->get();

        return view('Admin.kyc.index', compact('profiles', 'status', 'counts', 'incompleteOrganizers'));
    }

    public function show(int $id)
    {
        if (!session('admin_login')) {
            return redirect()->route('admin.login');
        }

        $profile = OrganizerProfile::findForAdmin($id);

        abort_if(!$profile, 404, 'Profil KYC tidak ditemukan.');

        return view('Admin.kyc.show', compact('profile'));
    }

    public function document(int $id, string $type)
    {
        if (!session('admin_login')) {
            return redirect()->route('admin.login');
        }

        $columns = [
            'ktp' => 'ktp_image',
            'npwp' => 'npwp_image',
        ];

        abort_unless(isset($columns[$type]), 404);

        $profile = OrganizerProfile::findForAdmin($id);

        abort_if(!$profile, 404, 'Profil KYC tidak ditemukan.');

        $path = $profile->{$columns[$type]};

        abort_if(!$path, 404, 'Dokumen belum tersedia.');

        $disk = Storage::disk(config('filesystems.private_disk', 'local'));

        abort_unless($disk->exists($path), 404, 'File dokumen tidak ditemukan.');

        return response()->file($disk->path($path));
    }

    // App/Http/Controllers/Admin/AdminKycController.php
    public function approve(int $id)
    {
        if (!session('admin_login')) {
            return redirect()->route('admin.login');
        }

        $profile = OrganizerProfile::findForAdmin($id);
        abort_if(!$profile, 404, 'Profil KYC tidak ditemukan.');

        $updated = OrganizerProfile::updatePendingStatus($id, 'verified');

        if (!$updated) {
            return redirect()
                ->route('admin.kyc.show', $id)
                ->with('error', 'KYC tidak dapat diproses. Periksa status terbaru.');
        }

        // Update status user menjadi active setelah disetujui admin
        DB::table('users')->where('id', $profile->user_id)->update(['status' => 'verified']);

        Mail::to($profile->user_email)->send(new KycApprovedMail($profile));

        return redirect()
            ->route('admin.kyc.index')
            ->with('success', 'KYC EO berhasil diverifikasi dan email notifikasi telah dikirim.');
    }

    public function reject(Request $request, int $id)
    {
        if (!session('admin_login')) {
            return redirect()->route('admin.login');
        }

        $data = $request->validate([
            'rejection_reason' => 'required|string|max:2000',
        ]);

        // 1. Ambil data profil untuk email
        $profile = OrganizerProfile::findForAdmin($id);
        abort_if(!$profile, 404, 'Profil KYC tidak ditemukan.');

        // 2. Update status ke database
        $updated = OrganizerProfile::updatePendingStatus($id, 'rejected', $data['rejection_reason']);

        if (!$updated) {
            return redirect()
                ->route('admin.kyc.show', $id)
                ->with('error', 'KYC tidak dapat diproses. Periksa status terbaru.');
        }

        // 3. Kirim Email Notifikasi & Alasan Penolakan
        Mail::to($profile->user_email)->send(new KycRejectedMail($profile, $data['rejection_reason']));

        return redirect()
            ->route('admin.kyc.index')
            ->with('success', 'KYC EO ditolak dan email penolakan telah dikirim.');
    }
}
