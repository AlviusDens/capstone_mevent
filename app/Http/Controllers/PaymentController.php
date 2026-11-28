<?php

namespace App\Http\Controllers;

use App\Mail\SendTicketEmail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Midtrans\Config;
use Midtrans\Notification;
use Throwable;

/**
 * Catatan: method store() lama (flow "MIVENT-...") sudah dihapus.
 * Pembuatan order sekarang hanya lewat CheckoutController::store().
 */
class PaymentController extends Controller
{
    /**
     * Webhook notifikasi dari Midtrans (POST /midtrans/callback).
     * Pastikan route ini dikecualikan dari CSRF (bootstrap/app.php).
     */
    public function callback(Request $request)
    {
        Config::$serverKey    = (string) config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');

        try {
            // Library ini mengambil ulang status dari API Midtrans (bukan percaya buta pada body request)
            $notif = new Notification();
            $payload = json_decode(json_encode($notif->getResponse()), true);
        } catch (Throwable $e) {
            Log::warning('Midtrans callback tidak valid: ' . $e->getMessage());
            return response()->json(['message' => $e->getMessage()], 400);
        }

        $order = DB::table('orders')->where('order_code', $payload['order_id'] ?? '')->first();
        if (!$order) {
            return response()->json(['message' => 'Order tidak ditemukan'], 404);
        }

        try {
            $this->applyMidtransStatus($order, $payload);
        } catch (Throwable $e) {
            Log::error('Gagal memproses callback Midtrans: ' . $e->getMessage());
            // 500 => Midtrans akan mengirim ulang notifikasi
            return response()->json(['message' => 'Gagal memproses'], 500);
        }

        return response()->json(['message' => 'OK']);
    }

    /**
     * Halaman tiket. Jika order masih pending, sinkronkan status ke Midtrans
     * (berguna saat webhook belum sampai, mis. di localhost).
     */
    public function showTicket($orderCode)
    {
        $order = DB::table('orders')
            ->join('events', 'orders.event_id', '=', 'events.id')
            ->select('orders.*', 'events.title as event_title', 'events.start_time', 'events.venue_name')
            ->where('orders.order_code', $orderCode)
            ->first();

        if (!$order) {
            abort(404, 'Tiket tidak ditemukan.');
        }

        if ($order->status === 'pending') {
            Config::$serverKey    = (string) config('midtrans.server_key');
            Config::$isProduction = (bool) config('midtrans.is_production');

            try {
                $status = json_decode(json_encode(\Midtrans\Transaction::status($orderCode)), true);
                $this->applyMidtransStatus($order, $status);
                $order->status = DB::table('orders')->where('id', $order->id)->value('status');
            } catch (Throwable $e) {
                Log::warning('Gagal cek status Midtrans: ' . $e->getMessage());
            }
        }

        $items = DB::table('order_items')
            ->join('ticket_types', 'order_items.ticket_type_id', '=', 'ticket_types.id')
            ->select('order_items.*', 'ticket_types.name as ticket_name')
            ->where('order_items.order_id', $order->id)
            ->get();

        $e_tickets = DB::table('e_tickets')
            ->where('order_id', $order->id)
            ->get();

        return view('ticket_success', compact('order', 'items', 'e_tickets'));
    }

    /**
     * Satu-satunya tempat yang mengubah status order berdasarkan status Midtrans.
     * Dipakai oleh webhook dan showTicket. Idempoten (aman dipanggil berulang).
     */
    private function applyMidtransStatus(object $order, array $p): void
    {
        $status = (string) ($p['transaction_status'] ?? '');
        $fraud  = (string) ($p['fraud_status'] ?? 'accept');
        $isPaid = $status === 'settlement' || ($status === 'capture' && $fraud === 'accept');
        $sendEmail = false;

        DB::transaction(function () use ($order, $p, $status, $isPaid, &$sendEmail) {
            // Kunci baris order agar callback ganda tidak balapan
            $o = DB::table('orders')->where('id', $order->id)->lockForUpdate()->first();

            $payment = [
                'payment_gateway' => 'midtrans',
                'transaction_id'  => $p['transaction_id'] ?? null,
                'payment_method'  => $p['payment_type'] ?? 'unknown',
                'amount'          => $o->grand_total,
                'raw_response'    => json_encode($p),
                'updated_at'      => now(),
            ];

            $paymentExists = DB::table('payments')->where('order_id', $o->id)->exists();
            $savePayment = function (array $extra) use ($o, $payment, $paymentExists) {
                if ($paymentExists) {
                    DB::table('payments')->where('order_id', $o->id)->update($payment + $extra);
                } else {
                    DB::table('payments')->insert($payment + $extra + ['order_id' => $o->id, 'created_at' => now()]);
                }
            };

            $items = DB::table('order_items')->where('order_id', $o->id)->get();

            // ----- Pembayaran berhasil -----
            if ($isPaid) {
                if ($o->status === 'pending') {
                    DB::table('orders')->where('id', $o->id)->update([
                        'status'         => 'paid',
                        'payment_method' => $payment['payment_method'],
                        'paid_at'        => now(),
                        'updated_at'     => now(),
                    ]);
                    $savePayment(['status' => 'paid', 'paid_at' => now()]);

                    DB::table('e_tickets')->where('order_id', $o->id)->where('status', 'pending')
                        ->update(['status' => 'valid', 'updated_at' => now()]);

                    // Pindahkan kuota: reserved -> sold
                    foreach ($items as $it) {
                        DB::table('ticket_types')->where('id', $it->ticket_type_id)->update([
                            'reserved_quota' => DB::raw('GREATEST(reserved_quota - ' . (int) $it->quantity . ', 0)'),
                            'sold_quota'     => DB::raw('sold_quota + ' . (int) $it->quantity),
                            'updated_at'     => now(),
                        ]);
                    }

                    $sendEmail = true; // hanya pada transisi pending -> paid
                } elseif ($o->status === 'paid') {
                    // Sinkron data (mis. capture -> settlement), tanpa efek samping lain
                    $savePayment(['status' => 'paid']);
                }
                return;
            }

            // ----- Gagal / kedaluwarsa / dibatalkan -----
            if (in_array($status, ['expire', 'deny', 'cancel', 'failure'], true)) {
                if ($o->status === 'pending') {
                    DB::table('orders')->where('id', $o->id)->update(['status' => 'cancelled', 'updated_at' => now()]);
                    $savePayment(['status' => 'failed']);

                    DB::table('e_tickets')->where('order_id', $o->id)
                        ->update(['status' => 'cancelled', 'updated_at' => now()]);

                    foreach ($items as $it) {
                        DB::table('ticket_types')->where('id', $it->ticket_type_id)->update([
                            'reserved_quota' => DB::raw('GREATEST(reserved_quota - ' . (int) $it->quantity . ', 0)'),
                            'updated_at'     => now(),
                        ]);
                    }
                }
                return;
            }

            // ----- Pending: simpan payment_type lebih awal -----
            if ($status === 'pending') {
                if ($o->status === 'pending') {
                    $savePayment(['status' => 'pending']);
                }
                return;
            }

            // ----- refund / partial_refund / chargeback -----
            // Status refund dikelola MassRefundDisputeController. Di sini hanya catat respons terakhir.
            if ($paymentExists) {
                DB::table('payments')->where('order_id', $o->id)
                    ->update(['raw_response' => $payment['raw_response'], 'updated_at' => now()]);
            }
        });

        if ($sendEmail) {
            try {
                $full = DB::table('orders')
                    ->join('events', 'orders.event_id', '=', 'events.id')
                    ->select('orders.*', 'events.title as event_title', 'events.start_time', 'events.venue_name')
                    ->where('orders.id', $order->id)
                    ->first();

                if ($full && $full->customer_email) {
                    Mail::to($full->customer_email)->send(new SendTicketEmail($full, null));
                }
            } catch (Throwable $e) {
                Log::error('Gagal mengirim email tiket: ' . $e->getMessage());
            }
        }
    }
}
