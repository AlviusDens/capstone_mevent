<?php

namespace App\Http\Controllers\Panitia;

use App\Http\Controllers\Controller;
use App\Services\TicketQrService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PanitiaScanController extends Controller
{
    private function resolveAuthorizedEoId(): ?int
    {
        $user = Auth::user();

        if (!$user) {
            return null;
        }

        if ($user->role === 'organizer') {
            return $user->id;
        }

        if ($user->role === 'panitia' && !empty($user->eo_id)) {
            return $user->eo_id;
        }

        return null;
    }
    
    // Menampilkan halaman utama scanner (kamera / input kode tiket)
    public function index()
    {
        $user = Auth::user();
        if (!$user || !in_array($user->role, ['panitia', 'organizer'], true)) {
            return redirect()->route('panitia.login')
                ->with('error', 'Silakan login sebagai panitia terlebih dahulu.');
        }

        return view('EO.Panitia.scan');
    }

    // Memproses hasil scan QR code atau input kode tiket
    public function processScan(Request $request)
    {
        $request->validate([
            'ticket_code' => 'required|string|max:255',
        ]);

        $code = trim($request->ticket_code);
        $verifiedOrderCode = TicketQrService::verifyPayload($code);

        $ticketQuery = DB::table('e_tickets')
            ->join('orders', 'e_tickets.order_id', '=', 'orders.id')
            ->join('events', 'orders.event_id', '=', 'events.id')
            ->leftJoin('order_items', 'e_tickets.order_item_id', '=', 'order_items.id')
            ->leftJoin('ticket_types', 'order_items.ticket_type_id', '=', 'ticket_types.id')
            ->select(
                'e_tickets.id',
                'e_tickets.ticket_code',
                'e_tickets.status',
                'e_tickets.checked_in_at',
                'e_tickets.attendee_name',
                'e_tickets.attendee_email',
                'orders.status as order_status',          // BARU: status pembayaran order
                'events.user_id as eo_user_id',
                'events.title as event_title',
                DB::raw("COALESCE(ticket_types.name, '-') as ticket_type_name")
            );

        if ($verifiedOrderCode !== null) {
            // QR email mengenkode payload order_code.hmac; pilih tiket valid berikutnya pada order tersebut
            $ticket = (clone $ticketQuery)
                ->where('orders.order_code', $verifiedOrderCode)
                ->orderByRaw("CASE WHEN e_tickets.status = 'valid' THEN 0 ELSE 1 END")
                ->orderByDesc('e_tickets.checked_in_at')
                ->orderBy('e_tickets.id')
                ->first();
        } else {
            $ticket = (clone $ticketQuery)
                ->where(function ($query) use ($code) {
                    $query->where('e_tickets.ticket_code', $code)
                        ->orWhere('e_tickets.qr_code_hash', $code);
                })
                ->first();

            if (!$ticket) {
                $ticket = (clone $ticketQuery)
                    ->where('orders.order_code', $code)
                    ->orderByRaw("CASE WHEN e_tickets.status = 'valid' THEN 0 ELSE 1 END")
                    ->orderByDesc('e_tickets.checked_in_at')
                    ->orderBy('e_tickets.id')
                    ->first();
            }
        }

        if (!$ticket) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tiket tidak ditemukan di dalam sistem!'
            ], 404);
        }

        // ===== 1. Identitas pemindai (fail-closed: tanpa identitas / tanpa hak => ditolak) =====
        $panitiaId = session('panitia_user_id') ?? session('user_id') ?? (Auth::check() ? Auth::id() : null);
        if (!$panitiaId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Sesi panitia tidak valid. Silakan login ulang.'
            ], 401);
        }

        $scanner   = DB::table('users')->where('id', $panitiaId)->first(['id', 'role', 'eo_id']);
        $ownerEoId = $scanner
            ? ($scanner->eo_id ?: ($scanner->role === 'organizer' ? $scanner->id : null))
            : null;

        if (!$ownerEoId || (int) $ticket->eo_user_id !== (int) $ownerEoId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak! Tiket ini bukan milik event penyelenggara Anda.'
            ], 403);
        }

        // ===== 2. Tiket sudah pernah digunakan =====
        if ($ticket->status === 'used') {
            // Jika baru saja di-scan <= 3 detik lalu (double-trigger kamera), tetap tampilkan sukses
            if ($ticket->checked_in_at && abs(now()->diffInSeconds(Carbon::parse($ticket->checked_in_at))) <= 3) {
                return $this->successResponse($ticket, Carbon::parse($ticket->checked_in_at));
            }

            $waktuScan = $ticket->checked_in_at
                ? Carbon::parse($ticket->checked_in_at)->format('H:i:s')
                : '-';

            return response()->json([
                'status'  => 'warning',
                'message' => "Tiket sudah pernah digunakan (Check-in pukul {$waktuScan}) atas nama: {$ticket->attendee_name} ({$ticket->ticket_type_name})"
            ], 400);
        }

        // ===== 3. AKAR MASALAH SEBELUMNYA =====
        // Hanya tiket berstatus 'valid' DAN order berstatus 'paid' yang boleh check-in.
        // Sebelumnya status lain (pending / cancelled / refunded) ikut lolos.
        if ($ticket->status !== 'valid' || $ticket->order_status !== 'paid') {
            $message = match (true) {
                $ticket->status === 'refunded' || $ticket->order_status === 'refunded'
                => 'Tiket tidak berlaku: pesanan ini sudah di-refund.',
                $ticket->status === 'cancelled' || $ticket->order_status === 'cancelled'
                => 'Tiket tidak berlaku: pesanan dibatalkan atau kedaluwarsa.',
                $ticket->status === 'pending' || $ticket->order_status === 'pending'
                => 'Tiket belum aktif: pembayaran belum selesai.',
                default
                => 'Tiket tidak valid untuk check-in.',
            };

            return response()->json([
                'status'  => 'error',
                'message' => $message,
            ], 403);
        }

        // ===== 4. Check-in atomik (anti scan ganda bersamaan) =====
        $checkedInAt = now();

        $affected = DB::table('e_tickets')
            ->where('id', $ticket->id)
            ->where('status', 'valid')          // hanya berhasil jika masih 'valid'
            ->update([
                'status'        => 'used',
                'checked_in_at' => $checkedInAt,
                'updated_at'    => $checkedInAt,
            ]);

        if ($affected === 0) {
            return response()->json([
                'status'  => 'warning',
                'message' => 'Tiket baru saja digunakan oleh pemindai lain.',
            ], 400);
        }

        return $this->successResponse($ticket, $checkedInAt);
    }

    private function successResponse(object $ticket, Carbon $checkedInAt)
    {
        return response()->json([
            'status'  => 'success',
            'message' => 'Check-in Berhasil!',
            'data'    => [
                'attendee_name' => $ticket->attendee_name,
                'event_title'   => $ticket->event_title,
                'ticket_type'   => $ticket->ticket_type_name,
                'ticket_code'   => $ticket->ticket_code,
                'checked_in_at' => $checkedInAt->format('d M Y, H:i:s'),
            ],
        ]);
    }
}
