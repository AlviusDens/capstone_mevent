<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;
use Throwable;

class CheckoutController extends Controller
{
    // Menampilkan halaman checkout
    public function show($slug)
    {
        $event = DB::table('events')
            ->where('slug', $slug)
            ->where('status', 'published')
            ->first();

        if (!$event) {
            abort(404, 'Event tidak ditemukan.');
        }

        if ($this->isEventEnded($event)) {
            return redirect()->route('events.show', $event->slug)
                ->with('error', 'Event ini sudah berakhir. Tiket tidak dapat dibeli.');
        }

        $e_tickets = DB::table('ticket_types')
            ->where('event_id', $event->id)
            ->orderBy('price', 'asc')
            ->get();

        return view('checkout_tiket', compact('event', 'e_tickets'));
    }

    // Memproses checkout dan membuat transaksi Midtrans
    public function store(Request $request)
    {
        $validated = $request->validate([
            'event_id'     => 'required|integer',
            'buyer_name'   => 'required|string|max:255',
            'buyer_email'  => 'required|email|max:255',
            'buyer_phone'  => 'required|string|max:20',
            'quantities'   => 'required|array',
            'quantities.*' => 'required|integer|min:0',
        ]);

        // Pastikan event masih aktif dan belum melewati tanggal berakhir sebelum melanjutkan order/snap token lama
        $targetEvent = DB::table('events')
            ->where('id', $validated['event_id'])
            ->where('status', 'published')
            ->first();

        if (!$targetEvent) {
            return response()->json(['message' => 'Event tidak ditemukan.'], 422);
        }

        if ($this->isEventEnded($targetEvent)) {
            return response()->json(['message' => 'Event ini sudah berakhir. Tiket tidak dapat dibeli.'], 422);
        }

        //cek apakah ada order pending untuk event dan email yang sama
        $existingPendingOrder = DB::table('orders')
            ->where('event_id', $targetEvent->id)
            ->whereRaw('LOWER(customer_email) = ?', [strtolower(trim($validated['buyer_email']))])
            ->where('status', 'pending')
            ->whereNotNull('snap_token')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->orderByDesc('id')
            ->first();

        if ($existingPendingOrder) {
            return response()->json([
                'message'    => 'Anda masih memiliki transaksi yang belum dibayar untuk event ini. Melanjutkan pembayaran sebelumnya.',
                'order_code' => $existingPendingOrder->order_code,
                'snap_token' => $existingPendingOrder->snap_token,
            ], 200);
        }

        try {
            // ===== 1. Buat order + reservasi stok + e-ticket (status pending) =====
            ['order' => $order, 'midtrans_items' => $midtransItems] = DB::transaction(function () use ($validated) {

                $event = DB::table('events')
                    ->where('id', $validated['event_id'])
                    ->where('status', 'published')
                    ->first();

                if (!$event) {
                    throw new DomainException('Event tidak ditemukan.');
                }
                if ($this->isEventEnded($event)) {
                    throw new DomainException('Event ini sudah berakhir. Tiket tidak dapat dibeli.');
                }

                // Hanya tiket dengan jumlah > 0
                $quantities = collect($validated['quantities'])
                    ->map(fn($qty) => (int) $qty)
                    ->filter(fn($qty) => $qty > 0);

                if ($quantities->isEmpty()) {
                    throw new DomainException('Pilih minimal satu tiket.');
                }

                $ticketTypes = DB::table('ticket_types')
                    ->where('event_id', $event->id)
                    ->whereIn('id', $quantities->keys()->all())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');

                if ($ticketTypes->count() !== $quantities->count()) {
                    throw new DomainException('Jenis tiket tidak valid.');
                }

                $now           = now();
                $total         = 0;
                $items         = [];
                $midtransItems = [];

                foreach ($quantities as $ticketId => $quantity) {
                    $ticket = $ticketTypes[$ticketId];

                    // Jendela penjualan
                    if ($ticket->start_sales && $now->lt(Carbon::parse($ticket->start_sales))) {
                        throw new DomainException('Penjualan tiket ' . $ticket->name . ' belum dibuka.');
                    }
                    if ($ticket->end_sales && $now->gt(Carbon::parse($ticket->end_sales))) {
                        throw new DomainException('Penjualan tiket ' . $ticket->name . ' sudah ditutup.');
                    }

                    // Stok
                    $available = $ticket->quota
                        - ($ticket->reserved_quota ?? 0)
                        - ($ticket->sold_quota ?? 0);

                    if ($quantity > $available) {
                        throw new DomainException('Stok tiket ' . $ticket->name . ' tidak mencukupi.');
                    }

                    if (!empty($ticket->max_per_order) && $quantity > $ticket->max_per_order) {
                        throw new DomainException('Jumlah tiket ' . $ticket->name . ' melebihi batas pembelian.');
                    }

                    $price    = (int) round((float) $ticket->price);
                    $subtotal = $price * $quantity;
                    $total   += $subtotal;

                    $items[] = [
                        'ticket'   => $ticket,
                        'quantity' => $quantity,
                        'price'    => $price,
                        'subtotal' => $subtotal,
                    ];

                    $midtransItems[] = [
                        'id'       => (string) $ticket->id,
                        'price'    => $price,
                        'quantity' => $quantity,
                        'name'     => mb_substr($ticket->name, 0, 50),
                    ];
                }

                if ($total <= 0) {
                    throw new DomainException('Tiket gratis belum dapat diproses lewat pembayaran online.');
                }

                // Reservasi stok (atomik)
                foreach ($items as $item) {
                    DB::table('ticket_types')
                        ->where('id', $item['ticket']->id)
                        ->increment('reserved_quota', $item['quantity']);
                }

                // Order
                $orderCode = 'ORD-' . strtoupper(Str::random(12));
                $orderId = DB::table('orders')->insertGetId([
                    'order_code'     => $orderCode,
                    'user_id'        => null,
                    'customer_name'  => $validated['buyer_name'],
                    'customer_email' => $validated['buyer_email'],
                    'customer_phone' => $validated['buyer_phone'],
                    'event_id'       => $event->id,
                    'total_amount'   => $total,
                    'platform_fee'   => 0,
                    'grand_total'    => $total,
                    'status'         => 'pending',
                    'expires_at'     => now()->addHours(24),
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                // Order items + e-ticket
                foreach ($items as $item) {
                    $orderItemId = DB::table('order_items')->insertGetId([
                        'order_id'       => $orderId,
                        'ticket_type_id' => $item['ticket']->id,
                        'quantity'       => $item['quantity'],
                        'price'          => $item['price'],
                        'subtotal'       => $item['subtotal'],
                        'created_at'     => now(),
                        'updated_at'     => now(),
                    ]);

                    for ($i = 0; $i < $item['quantity']; $i++) {
                        $ticketCode = 'TKT-' . strtoupper(Str::random(10));

                        DB::table('e_tickets')->insert([
                            'order_id'       => $orderId,
                            'order_item_id'  => $orderItemId,
                            'ticket_code'    => $ticketCode,
                            'qr_code_hash'   => md5($ticketCode),
                            'attendee_name'  => $validated['buyer_name'],
                            'attendee_email' => $validated['buyer_email'],
                            'attendee_phone' => $validated['buyer_phone'],
                            // 'pending' sampai pembayaran settlement (diubah jadi 'valid' di PaymentController)
                            'status'         => 'pending',
                            'created_at'     => now(),
                            'updated_at'     => now(),
                        ]);
                    }
                }

                // Baris payments dibuat sejak awal; diisi data asli dari callback Midtrans
                DB::table('payments')->insert([
                    'order_id'        => $orderId,
                    'payment_gateway' => 'midtrans',
                    'payment_method'  => 'unknown',
                    'amount'          => $total,
                    'status'          => 'pending',
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ]);

                return [
                    'order'          => DB::table('orders')->where('id', $orderId)->first(),
                    'midtrans_items' => $midtransItems,
                ];
            });

            // ===== 2. Snap token Midtrans =====
            Config::$serverKey    = (string) config('midtrans.server_key');
            Config::$isProduction = (bool) config('midtrans.is_production');
            Config::$isSanitized  = true;
            Config::$is3ds        = true;

            $params = [
                'transaction_details' => [
                    'order_id'     => $order->order_code,
                    'gross_amount' => (int) round((float) $order->grand_total),
                ],
                'item_details'     => $midtransItems,
                'customer_details' => [
                    'first_name' => $order->customer_name,
                    'email'      => $order->customer_email,
                    'phone'      => $order->customer_phone,
                ],
                'expiry' => ['unit' => 'hours', 'duration' => 24],

                // Opsional: batasi ke metode yang bisa di-refund via API (hapus komentar jika ingin dipakai)
                // 'enabled_payments' => ['gopay', 'shopeepay', 'credit_card'],
            ];

            try {
                $snapToken = Snap::getSnapToken($params);
            } catch (Throwable $e) {
                // Snap gagal: lepaskan stok yang sudah direservasi
                $this->cancelOrder($order->id);
                throw $e;
            }

            DB::table('orders')
                ->where('id', $order->id)
                ->update(['snap_token' => $snapToken, 'updated_at' => now()]);

            return response()->json([
                'success'    => true,
                'snap_token' => $snapToken,
                'order_code' => $order->order_code,
            ]);
        } catch (DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('Checkout gagal: ' . $e->getMessage());

            return response()->json([
                'message' => 'Terjadi kesalahan saat memproses pesanan. Silakan coba lagi.',
            ], 500);
        }
    }

    /**
     * Cek apakah event sudah berakhir (melewati waktu sekarang).
     */
    private function isEventEnded(object $event): bool
    {
        $cutoff = $event->end_time ?? $event->start_time ?? null;

        return $cutoff === null || Carbon::parse($cutoff)->lte(now());
    }

    /**
     * Batalkan order pending dan kembalikan reserved_quota.
     */
    private function cancelOrder(int $orderId): void
    {
        DB::transaction(function () use ($orderId) {
            $changed = DB::table('orders')
                ->where('id', $orderId)
                ->where('status', 'pending')
                ->update(['status' => 'cancelled', 'updated_at' => now()]);

            if (!$changed) {
                return;
            }

            DB::table('payments')->where('order_id', $orderId)
                ->update(['status' => 'failed', 'updated_at' => now()]);
            DB::table('e_tickets')->where('order_id', $orderId)
                ->update(['status' => 'cancelled', 'updated_at' => now()]);

            foreach (DB::table('order_items')->where('order_id', $orderId)->get() as $it) {
                DB::table('ticket_types')->where('id', $it->ticket_type_id)->update([
                    'reserved_quota' => DB::raw('GREATEST(reserved_quota - ' . (int) $it->quantity . ', 0)'),
                    'updated_at'     => now(),
                ]);
            }
        });
    }
}
