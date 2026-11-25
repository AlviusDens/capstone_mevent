<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\SendTicketEmail;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Notification;

class PaymentController extends Controller
{

    public function callback(Request $request)
    {
        Config::$serverKey    = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production');

        try {
            $notif = new Notification();   // library ini memverifikasi ulang ke API Midtrans
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }

        $order = DB::table('orders')->where('order_code', $notif->order_id)->first();
        if (!$order) {
            return response()->json(['message' => 'Order tidak ditemukan'], 404);
        }

        $this->applyMidtransStatus($order, json_decode(json_encode($notif->getResponse()), true));

        return response()->json(['message' => 'OK']);
    }

    private function applyMidtransStatus(object $order, array $p): void
    {
        $status = $p['transaction_status'] ?? '';
        $fraud  = $p['fraud_status'] ?? 'accept';
        $isPaid = $status === 'settlement' || ($status === 'capture' && $fraud === 'accept');
        $sendEmail = false;

        DB::transaction(function () use ($order, $p, $status, $isPaid, &$sendEmail) {
            $o = DB::table('orders')->where('id', $order->id)->lockForUpdate()->first();

            $payment = [
                'payment_gateway' => 'midtrans',
                'transaction_id'  => $p['transaction_id'] ?? null,
                'payment_method'  => $p['payment_type'] ?? 'unknown',
                'amount'          => $o->grand_total,
                'raw_response'    => json_encode($p),
                'updated_at'      => now(),
            ];
            $exists = DB::table('payments')->where('order_id', $o->id)->exists();
            $save = fn(array $extra) => $exists
                ? DB::table('payments')->where('order_id', $o->id)->update($payment + $extra)
                : DB::table('payments')->insert($payment + $extra + ['order_id' => $o->id, 'created_at' => now()]);

            $items = DB::table('order_items')->where('order_id', $o->id)->get();

            if ($isPaid) {
                if ($o->status === 'pending') {
                    DB::table('orders')->where('id', $o->id)->update([
                        'status' => 'paid',
                        'payment_method' => $payment['payment_method'],
                        'paid_at' => now(),
                        'updated_at' => now(),
                    ]);
                    $save(['status' => 'paid', 'paid_at' => now()]);
                    DB::table('e_tickets')->where('order_id', $o->id)->where('status', 'pending')
                        ->update(['status' => 'valid', 'updated_at' => now()]);
                    foreach ($items as $it) {
                        DB::table('ticket_types')->where('id', $it->ticket_type_id)->update([
                            'reserved_quota' => DB::raw('GREATEST(reserved_quota - ' . (int) $it->quantity . ', 0)'),
                            'sold_quota'     => DB::raw('sold_quota + ' . (int) $it->quantity),
                            'updated_at'     => now(),
                        ]);
                    }
                    $sendEmail = true;               // hanya sekali
                } elseif ($o->status === 'paid') {
                    $save(['status' => 'paid']);     // sinkron capture -> settlement
                }
                return;
            }

            if (in_array($status, ['expire', 'deny', 'cancel'], true)) {
                if ($o->status === 'pending') {
                    DB::table('orders')->where('id', $o->id)->update(['status' => 'cancelled', 'updated_at' => now()]);
                    $save(['status' => 'failed']);
                    DB::table('e_tickets')->where('order_id', $o->id)->update(['status' => 'cancelled', 'updated_at' => now()]);
                    foreach ($items as $it) {
                        DB::table('ticket_types')->where('id', $it->ticket_type_id)->update([
                            'reserved_quota' => DB::raw('GREATEST(reserved_quota - ' . (int) $it->quantity . ', 0)'),
                        ]);
                    }
                }
                return;
            }

            if ($status === 'pending' && $o->status === 'pending') {
                $save(['status' => 'pending']);      // simpan payment_type (misal gopay) lebih awal
                return;
            }

            // refund / partial_refund / chargeback: hanya dicatat. Status refund
            // dikelola MassRefundDisputeController supaya tidak balapan.
            if ($exists) {
                DB::table('payments')->where('order_id', $o->id)
                    ->update(['raw_response' => $payment['raw_response'], 'updated_at' => now()]);
            }
        });

        if ($sendEmail) {
            try {
                $full = DB::table('orders')
                    ->join('events', 'orders.event_id', '=', 'events.id')
                    ->select('orders.*', 'events.title as event_title', 'events.start_time', 'events.venue_name')
                    ->where('orders.id', $order->id)->first();

                if ($full && $full->customer_email) {
                    Mail::to($full->customer_email)->send(new SendTicketEmail($full, null));
                }
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email tiket: ' . $e->getMessage());
            }
        }
    }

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
            Config::$serverKey = config('midtrans.server_key');
            Config::$isProduction = config('midtrans.is_production');

            try {
                $status = json_decode(json_encode(\Midtrans\Transaction::status($orderCode)), true);
                $this->applyMidtransStatus($order, $status);
                $order->status = DB::table('orders')->where('id', $order->id)->value('status');
            } catch (\Throwable $e) {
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
}
