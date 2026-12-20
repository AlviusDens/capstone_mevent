<?php

namespace App\Http\Controllers\EO;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

class EOKycController extends Controller
{
    private const OTP_TTL_SECONDS = 180;
    private const OTP_RESEND_COOLDOWN_SECONDS = 60;

    public static function sendOtp(int $userId, string $name, string $email): void
    {
        $normalizedEmail = strtolower(trim($email));
        $otp = (string) random_int(100000, 999999);

        Mail::raw(
            "Halo {$name},\n\n"
                . "Kode OTP pendaftaran EO kamu adalah: {$otp}\n"
                . "Kode ini berlaku selama 3 menit.\n\n"
                . "Jangan bagikan kode ini kepada siapa pun.",
            function ($message) use ($normalizedEmail) {
                $message->to($normalizedEmail)
                    ->subject('OTP Pendaftaran EO - M!VENT');
            }
        );

        session([
            'eo_user_id'        => $userId,
            'eo_nama'           => $name,
            'eo_email'          => $normalizedEmail,
            'eo_otp_hash'       => hash('sha256', $otp),
            'eo_otp_expires_at' => now()->addSeconds(self::OTP_TTL_SECONDS)->timestamp,
            'eo_otp_sent_at'    => now()->timestamp,
            'eo_otp_verified'   => false,
        ]);
    }

    public function otp()
    {
        if (!session('eo_user_id')) {
            return redirect()->route('eo.register');
        }

        $email = session('eo_email');
        if (!$email) {
            $email = DB::table('users')
                ->where('id', session('eo_user_id'))
                ->where('role', 'organizer')
                ->value('email');

            if (!$email) {
                session()->forget(['eo_user_id', 'eo_nama', 'eo_email', 'eo_otp_hash', 'eo_otp_expires_at', 'eo_otp_sent_at', 'eo_otp_verified']);
                return redirect()->route('eo.register');
            }

            session(['eo_email' => $email]);
        }

        $sentAt = (int) session('eo_otp_sent_at', 0);
        $resendCooldown = $sentAt > 0
            ? max(0, self::OTP_RESEND_COOLDOWN_SECONDS - (now()->timestamp - $sentAt))
            : 0;

        return view('EO.Registration.otp', compact('email', 'resendCooldown'));
    }

    public function resendOtp()
    {
        $userId = session('eo_user_id');

        if (!$userId) {
            return redirect()->route('eo.register')
                ->with('error', 'Sesi pendaftaran berakhir. Silakan daftar kembali.');
        }

        $user = DB::table('users')
            ->where('id', $userId)
            ->where('role', 'organizer')
            ->first();

        if (!$user) {
            session()->forget(['eo_user_id', 'eo_nama', 'eo_email', 'eo_otp_hash', 'eo_otp_expires_at', 'eo_otp_sent_at', 'eo_otp_verified']);
            return redirect()->route('eo.register')
                ->with('error', 'Akun tidak ditemukan. Silakan daftar kembali.');
        }

        if ($user->status === 'verified') {
            session()->forget(['eo_otp_hash', 'eo_otp_expires_at', 'eo_otp_sent_at', 'eo_otp_verified']);
            return redirect()->route('eo.login')
                ->with('success', 'Akun EO Anda sudah terverifikasi. Silakan login.');
        }

        if (!is_null($user->email_verified_at)) {
            session()->forget(['eo_otp_hash', 'eo_otp_expires_at', 'eo_otp_sent_at']);
            return redirect()->route('eo.kyc');
        }

        $sentAt = (int) session('eo_otp_sent_at', 0);
        $elapsed = now()->timestamp - $sentAt;
        if ($sentAt > 0 && $elapsed < self::OTP_RESEND_COOLDOWN_SECONDS) {
            $remaining = self::OTP_RESEND_COOLDOWN_SECONDS - $elapsed;
            return back()->with('error', "Tunggu {$remaining} detik sebelum mengirim ulang kode OTP.");
        }

        try {
            self::sendOtp((int) $user->id, (string) $user->name, (string) $user->email);
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengirim ulang kode OTP. Silakan coba beberapa saat lagi.');
        }

        return back()->with('success', 'Kode OTP baru telah dikirim ke ' . $user->email . '.');
    }

    public function verifyOtp(Request $request)
    {
        if (!session('eo_user_id')) {
            return redirect()->route('eo.register');
        }

        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        $otpHash = session('eo_otp_hash');
        $expiresAt = session('eo_otp_expires_at');

        if (!$otpHash || !$expiresAt) {
            return back()->with(
                'error',
                'OTP tidak tersedia. Silakan klik Kirim Ulang OTP.'
            );
        }

        if (now()->timestamp > $expiresAt) {
            session()->forget([
                'eo_otp_hash',
                'eo_otp_expires_at',
            ]);

            return back()->with(
                'error',
                'Kode OTP sudah kedaluwarsa. Silakan klik Kirim Ulang OTP.'
            );
        }

        if (!hash_equals($otpHash, hash('sha256', $request->otp))) {
            return back()->with(
                'error',
                'Kode OTP salah. Silakan coba lagi.'
            );
        }

        // Simpan waktu verifikasi email ke database agar permanen lintas sesi
        DB::table('users')
            ->where('id', session('eo_user_id'))
            ->whereNull('email_verified_at')
            ->update([
                'email_verified_at' => now(),
                'updated_at'        => now(),
            ]);

        session([
            'eo_otp_verified' => true,
        ]);

        session()->forget([
            'eo_otp_hash',
            'eo_otp_expires_at',
            'eo_otp_sent_at',
        ]);

        return redirect()->route('eo.kyc');
    }

    public function kyc()
    {
        $userId = session('eo_user_id');

        if (!$userId) {
            return redirect()->route('eo.register');
        }

        $user = DB::table('users')
            ->where('id', $userId)
            ->where('role', 'organizer')
            ->first();

        if (!$user) {
            session()->forget(['eo_user_id', 'eo_nama', 'eo_email', 'eo_otp_verified']);
            return redirect()->route('eo.register');
        }

        if ($user->status === 'verified') {
            session()->forget('eo_otp_verified');
            return redirect()->route('eo.dashboard');
        }

        $profile = DB::table('organizer_profiles')
            ->where('user_id', $userId)
            ->first();

        if ($profile && $profile->verification_status === 'pending') {
            return redirect()->route('eo.pending');
        }

        // Izinkan akses form KYC jika OTP terverifikasi di sesi, email_verified_at terisi, atau status rejected
        $isEmailVerified = !is_null($user->email_verified_at);
        $isRejected = $profile && $profile->verification_status === 'rejected';

        if (!session('eo_otp_verified') && !$isEmailVerified && !$isRejected) {
            return redirect()->route('eo.otp');
        }

        return view('EO.Registration.kyc', compact('profile'));
    }

    public function submitKyc(Request $request)
    {
        $userId = session('eo_user_id');

        if (!$userId) {
            return redirect()->route('eo.register');
        }

        $user = DB::table('users')
            ->where('id', $userId)
            ->where('role', 'organizer')
            ->first();

        if (!$user) {
            session()->forget(['eo_user_id', 'eo_nama', 'eo_email', 'eo_otp_verified']);
            return redirect()->route('eo.register');
        }

        $existingProfile = DB::table('organizer_profiles')
            ->where('user_id', $userId)
            ->first();

        if ($existingProfile && $existingProfile->verification_status === 'verified') {
            session()->forget('eo_otp_verified');
            return redirect()->route('eo.dashboard');
        }

        $isEmailVerified = !is_null($user->email_verified_at);
        $isRejected = $existingProfile && $existingProfile->verification_status === 'rejected';

        if (!session('eo_otp_verified') && !$isEmailVerified && !$isRejected) {
            return redirect()->route('eo.otp');
        }

        $ktpRequired = (!$existingProfile || !$existingProfile->ktp_image) ? 'required' : 'nullable';

        $request->validate([
            'organization_name'   => 'required|string|max:255',
            'ktp_number'          => 'required|string|max:255',
            'ktp_image'           => "$ktpRequired|image|mimes:jpg,jpeg,png|max:2048",
            'npwp_number'         => 'nullable|string|max:255',
            'npwp_image'          => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'bank_name'           => 'required|string|max:255',
            'bank_account_number' => 'required|string|max:255',
            'bank_account_holder' => 'required|string|max:255',
        ]);

        $privateDisk = config('filesystems.private_disk', 's3_private');
        $oldKtpPath = $existingProfile->ktp_image ?? null;
        $oldNpwpPath = $existingProfile->npwp_image ?? null;
        $ktpPath = $oldKtpPath;
        $npwpPath = $oldNpwpPath;
        $uploadedKtpPath = null;
        $uploadedNpwpPath = null;

        try {
            if ($request->hasFile('ktp_image')) {
                $uploadedKtpPath = $request->file('ktp_image')->store('kyc/ktp', $privateDisk);
                $ktpPath = $uploadedKtpPath;
            }

            if ($request->hasFile('npwp_image')) {
                $uploadedNpwpPath = $request->file('npwp_image')->store('kyc/npwp', $privateDisk);
                $npwpPath = $uploadedNpwpPath;
            }

            DB::transaction(function () use ($request, $userId, $existingProfile, $ktpPath, $npwpPath) {
                $dataToSave = [
                    'organization_name'   => $request->organization_name,
                    'ktp_number'          => $request->ktp_number,
                    'ktp_image'           => $ktpPath,
                    'npwp_number'         => $request->npwp_number,
                    'npwp_image'          => $npwpPath,
                    'bank_name'           => $request->bank_name,
                    'bank_account_number' => $request->bank_account_number,
                    'bank_account_holder' => $request->bank_account_holder,
                    'verification_status' => 'pending',
                    'rejection_reason'    => null,
                    'updated_at'          => now(),
                ];

                if ($existingProfile) {
                    DB::table('organizer_profiles')
                        ->where('user_id', $userId)
                        ->update($dataToSave);
                } else {
                    $dataToSave['user_id'] = $userId;
                    $dataToSave['created_at'] = now();
                    DB::table('organizer_profiles')->insert($dataToSave);
                }

                DB::table('users')
                    ->where('id', $userId)
                    ->update([
                        'status'     => 'pending',
                        'updated_at' => now(),
                    ]);
            });
        } catch (\Throwable $e) {
            if ($uploadedKtpPath) {
                rescue(fn () => Storage::disk($privateDisk)->delete($uploadedKtpPath), report: true);
            }
            if ($uploadedNpwpPath) {
                rescue(fn () => Storage::disk($privateDisk)->delete($uploadedNpwpPath), report: true);
            }

            throw $e;
        }

        if ($uploadedKtpPath && $oldKtpPath && $oldKtpPath !== $uploadedKtpPath) {
            rescue(fn () => Storage::disk($privateDisk)->delete($oldKtpPath), report: true);
        }
        if ($uploadedNpwpPath && $oldNpwpPath && $oldNpwpPath !== $uploadedNpwpPath) {
            rescue(fn () => Storage::disk($privateDisk)->delete($oldNpwpPath), report: true);
        }

        session()->forget('eo_otp_verified');

        return redirect()->route('eo.pending');
    }

    public function pending()
    {
        $userId = session('eo_user_id');

        if (!$userId) {
            return redirect()->route('eo.register');
        }

        $user = DB::table('users')
            ->where('id', $userId)
            ->where('role', 'organizer')
            ->first();

        if ($user && $user->status === 'verified') {
            return redirect()->route('eo.dashboard');
        }

        $profile = DB::table('organizer_profiles')
            ->where('user_id', $userId)
            ->first();

        return view('EO.Registration.pending', compact('profile'));
    }
}
