<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MidtransRefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MassRefundDisputeController extends Controller
{
    /** Metode pembayaran yang mendukung auto-refund via API Midtrans */
    private const API_REFUNDABLE_METHODS = [
        'credit_card',
        'gopay',
        'shopeepay',
        'qris',
        'kredivo',
        'akulaku',
    ];

    public function index(Request $request)
    {
        $query = DB::table('events')
            ->join('users as eo', 'events.user_id', '=', 'eo.id')
            ->leftJoin('organizer_profiles', 'eo.id', '=', 'organizer_profiles.user_id')
            // Event yang telah terjadi
            ->where('events.start_time', '<=', now())
            ->whereIn('events.status', ['published', 'cancelled'])
            // Masih memiliki transaksi paid yang belum di-refund
            ->whereExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('orders')
                    ->whereColumn('orders.event_id', 'events.id')
                    ->where('orders.status', 'paid');
            })
            // Dana event belum dicairkan (payout belum approved/completed/transferred)
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('payouts')
                    ->whereColumn('payouts.event_id', 'events.id')
                    ->whereIn('payouts.status', ['approved', 'completed', 'transferred']);
            })
            ->select(
                'events.id',
                'events.title',
                'events.venue_name',
                'events.city',
                'events.start_time',
                'events.end_time',
                'events.status',
                'eo.name as eo_name',
                'eo.email as eo_email',
                DB::raw('COALESCE(organizer_profiles.organization_name, eo.name) as organization_name'),
                DB::raw("(SELECT COUNT(*) FROM orders WHERE orders.event_id = events.id AND orders.status = 'paid') as total_paid_orders"),
                DB::raw("(SELECT COALESCE(SUM(orders.grand_total), 0) FROM orders WHERE orders.event_id = events.id AND orders.status = 'paid') as total_paid_amount"),
                DB::raw("(SELECT COUNT(*) FROM e_tickets INNER JOIN orders ON e_tickets.order_id = orders.id WHERE orders.event_id = events.id AND orders.status = 'paid') as total_tickets_sold"),
                DB::raw("(SELECT COUNT(*) FROM e_tickets INNER JOIN orders ON e_tickets.order_id = orders.id WHERE orders.event_id = events.id AND orders.status = 'paid' AND e_tickets.status = 'used') as total_checked_in")
            )
            ->orderByDesc('events.start_time');

        if ($request->filled('search')) {
            $kw = '%' . trim($request->search) . '%';
            $query->where(function ($q) use ($kw) {
                $q->where('events.title', 'like', $kw)
                    ->orWhere('eo.name', 'like', $kw)
                    ->orWhere('organizer_profiles.organization_name', 'like', $kw);
            });
        }

        $eligibleEvents = $query->paginate(15)->withQueryString();
        $logs = $this->getRecentApiLogs(10);

        return view('Admin.mass-refund.index', compact('eligibleEvents', 'logs'));
    }

    public function show(int $eventId)
    {
        $event = DB::table('events')
            ->join('users as eo', 'events.user_id', '=', 'eo.id')
            ->leftJoin('organizer_profiles', 'eo.id', '=', 'organizer_profiles.user_id')
            ->where('events.id', $eventId)
            ->select(
                'events.id',
                'events.title',
                'events.venue_name',
                'events.city',
                'events.start_time',
                'events.end_time',
                'events.status',
                'eo.name as eo_name',
                'eo.email as eo_email',
                DB::raw('COALESCE(organizer_profiles.organization_name, eo.name) as organization_name')
            )
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event tidak ditemukan.'], 404);
        }

        // 1. Jumlah Penjualan Tiket (Breakdown per Jenis Tiket)
        $ticketBreakdown = DB::table('ticket_types')
            ->leftJoin('order_items', 'ticket_types.id', '=', 'order_items.ticket_type_id')
            ->leftJoin('orders', function ($join) {
                $join->on('order_items.order_id', '=', 'orders.id')
                    ->where('orders.status', '=', 'paid');
            })
            ->where('ticket_types.event_id', $eventId)
            ->groupBy('ticket_types.id', 'ticket_types.name', 'ticket_types.price', 'ticket_types.quota')
            ->select(
                'ticket_types.id',
                'ticket_types.name',
                'ticket_types.price',
                'ticket_types.quota',
                DB::raw('COALESCE(SUM(CASE WHEN orders.id IS NOT NULL THEN order_items.quantity ELSE 0 END), 0) as sold_qty'),
                DB::raw('COALESCE(SUM(CASE WHEN orders.id IS NOT NULL THEN order_items.subtotal ELSE 0 END), 0) as total_revenue')
            )
            ->orderBy('ticket_types.price')
            ->get();

        $totalTicketsSold = (int) $ticketBreakdown->sum('sold_qty');
        $totalTicketRevenue = (float) $ticketBreakdown->sum('total_revenue');

        // 2. Jumlah Peserta (Data e_tickets dari order paid)
        $attendeeStats = DB::table('e_tickets')
            ->join('orders', 'e_tickets.order_id', '=', 'orders.id')
            ->where('orders.event_id', $eventId)
            ->where('orders.status', 'paid')
            ->selectRaw("
                COUNT(e_tickets.id) as total_participants,
                SUM(CASE WHEN e_tickets.status = 'used' THEN 1 ELSE 0 END) as checked_in_count,
                SUM(CASE WHEN e_tickets.status = 'valid' THEN 1 ELSE 0 END) as not_checked_in_count
            ")
            ->first();

        $totalParticipants = (int) ($attendeeStats->total_participants ?? 0);
        $checkedInCount    = (int) ($attendeeStats->checked_in_count ?? 0);
        $notCheckedInCount = (int) ($attendeeStats->not_checked_in_count ?? 0);

        // 3. Rekap Metode Pembayaran
        $paymentMethods = DB::table('orders')
            ->leftJoin('payments', 'orders.id', '=', 'payments.order_id')
            ->where('orders.event_id', $eventId)
            ->where('orders.status', 'paid')
            ->groupBy(DB::raw("COALESCE(payments.payment_method, orders.payment_method, 'unknown')"))
            ->select(
                DB::raw("COALESCE(payments.payment_method, orders.payment_method, 'unknown') as payment_method"),
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw('COALESCE(SUM(orders.grand_total), 0) as total_amount')
            )
            ->orderByDesc('total_amount')
            ->get()
            ->map(function ($row) {
                $row->api_refundable = in_array(strtolower((string) $row->payment_method), self::API_REFUNDABLE_METHODS, true);
                return $row;
            });

        // 4. Jumlah Penjualan per Email
        $salesByEmail = DB::table('orders')
            ->where('orders.event_id', $eventId)
            ->where('orders.status', 'paid')
            ->groupBy('orders.customer_email')
            ->select(
                'orders.customer_email',
                DB::raw('MAX(orders.customer_name) as customer_name'),
                DB::raw('MAX(orders.customer_phone) as customer_phone'),
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw('COALESCE(SUM(orders.grand_total), 0) as total_amount'),
                DB::raw("(SELECT COALESCE(SUM(oi.quantity), 0)
                          FROM order_items oi
                          INNER JOIN orders o2 ON oi.order_id = o2.id
                          WHERE o2.event_id = {$eventId}
                            AND o2.status = 'paid'
                            AND o2.customer_email = orders.customer_email) as total_tickets")
            )
            ->orderByDesc('total_amount')
            ->get();

        return response()->json([
            'event' => $event,
            'ticket_summary' => [
                'total_sold'    => $totalTicketsSold,
                'total_revenue' => $totalTicketRevenue,
                'breakdown'     => $ticketBreakdown,
            ],
            'participant_summary' => [
                'total_participants'   => $totalParticipants,
                'checked_in_count'     => $checkedInCount,
                'not_checked_in_count' => $notCheckedInCount,
                'checkin_percentage'   => $totalParticipants > 0
                    ? round(($checkedInCount / $totalParticipants) * 100, 1)
                    : 0,
            ],
            'payment_methods' => $paymentMethods,
            'sales_by_email'  => $salesByEmail,
        ]);
    }

    /**
     * Eksekusi Mass Refund untuk seluruh order 'paid' pada satu event.
     */
    public function execute(Request $request, MidtransRefundService $midtrans)
    {
        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'reason'   => ['required', 'string', 'max:250'],
        ], [
            'reason.required' => 'Alasan Mass Refund wajib diisi (misal: Event fiktif / dibatalkan mendadak).',
        ]);

        set_time_limit(180);
        $adminId = $this->resolveAdminId();
        $eventId = (int) $validated['event_id'];
        $reason  = trim($validated['reason']);

        $event = DB::table('events')->where('id', $eventId)->first();
        if (!$event) {
            return back()->withErrors(['event_id' => 'Event tidak ditemukan.']);
        }

        // Pastikan dana event belum dicairkan ke EO
        $alreadyPaidOut = DB::table('payouts')
            ->where('event_id', $eventId)
            ->whereIn('status', ['approved', 'completed', 'transferred'])
            ->exists();

        if ($alreadyPaidOut) {
            return back()->withErrors(['event_id' => 'Mass Refund ditolak: Dana event ini sudah dicairkan (payout) ke EO.']);
        }

        $paidOrders = DB::table('orders')
            ->where('event_id', $eventId)
            ->where('status', 'paid')
            ->orderBy('id')
            ->get();

        if ($paidOrders->isEmpty()) {
            return back()->withErrors(['event_id' => 'Tidak ada transaksi lunas (paid) yang tersisa untuk di-refund pada event ini.']);
        }

        // Batalkan event agar tidak bisa dibeli lagi & tolak pengajuan payout yang masih pending
        DB::transaction(function () use ($eventId, $reason, $adminId) {
            DB::table('events')->where('id', $eventId)->update([
                'status'           => 'cancelled',
                'rejection_reason' => 'Mass Refund: ' . $reason,
                'updated_at'       => now(),
            ]);

            DB::table('payouts')
                ->where('event_id', $eventId)
                ->where('status', 'pending')
                ->update([
                    'status'           => 'rejected',
                    'rejection_reason' => 'Ditolak otomatis karena event menjalani Mass Refund: ' . $reason,
                    'processed_by'     => $adminId,
                    'processed_at'     => now(),
                    'updated_at'       => now(),
                ]);
        });

        $results = [
            'event_title' => $event->title,
            'success'     => [],
            'failed'      => [],
        ];

        foreach ($paidOrders as $order) {
            // Siapkan / klaim baris pada tabel refunds
            $existingRefund = DB::table('refunds')->where('order_id', $order->id)->first();

            if ($existingRefund) {
                if (in_array($existingRefund->status, ['refunded', 'processing'], true)) {
                    continue;
                }
                DB::table('refunds')->where('id', $existingRefund->id)->update([
                    'status'     => 'processing',
                    'reason'     => $reason,
                    'updated_at' => now(),
                ]);
                $refundId = $existingRefund->id;
            } else {
                $refundId = DB::table('refunds')->insertGetId([
                    'order_id'   => $order->id,
                    'event_id'   => $eventId,
                    'type'       => 'refund',
                    'amount'     => $order->grand_total,
                    'reason'     => $reason,
                    'status'     => 'processing',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $refundKey = 'MASS-RFND-' . $order->order_code . '-' . now()->format('YmdHis');
            $pg = $midtrans->executeRefund(
                $order->order_code,
                $refundKey,
                $order->grand_total,
                $reason
            );

            $this->writeApiAuditLog([
                'timestamp'   => now()->toDateTimeString(),
                'admin_id'    => $adminId,
                'refund_id'   => $refundId,
                'event_id'    => $eventId,
                'order_code'  => $order->order_code,
                'refund_key'  => $refundKey,
                'action_type' => 'event_mass_refund',
                'endpoint'    => $pg['endpoint'],
                'request'     => $pg['request_payload'],
                'http_status' => $pg['http_status'],
                'response'    => $pg['response_body'],
                'is_success'  => $pg['success'],
                'is_pg_call'  => true,
                'message'     => $pg['message'],
            ]);

            try {
                DB::transaction(function () use ($order, $refundId, $pg, $refundKey, $adminId, $reason) {
                    $common = [
                        'refund_key'       => $refundKey,
                        'admin_note'       => $reason,
                        'gateway_response' => json_encode($pg['response_body']),
                        'processed_by'     => $adminId,
                        'processed_at'     => now(),
                        'updated_at'       => now(),
                    ];

                    if (!$pg['success']) {
                        DB::table('refunds')->where('id', $refundId)->update($common + ['status' => 'failed']);
                        return;
                    }

                    DB::table('refunds')->where('id', $refundId)->update($common + [
                        'status'            => 'refunded',
                        'gateway_refund_id' => (string) ($pg['response_body']['refund_chargeback_id'] ?? $refundKey),
                    ]);

                    DB::table('orders')->where('id', $order->id)
                        ->update(['status' => 'refunded', 'updated_at' => now()]);

                    DB::table('payments')->where('order_id', $order->id)
                        ->update(['status' => 'refunded', 'updated_at' => now()]);

                    DB::table('e_tickets')
                        ->where('order_id', $order->id)
                        ->whereIn('status', ['valid', 'used'])
                        ->update(['status' => 'refunded', 'updated_at' => now()]);

                    foreach (DB::table('order_items')->where('order_id', $order->id)->get() as $it) {
                        DB::table('ticket_types')->where('id', $it->ticket_type_id)->update([
                            'sold_quota' => DB::raw('GREATEST(sold_quota - ' . (int) $it->quantity . ', 0)'),
                            'updated_at' => now(),
                        ]);
                    }
                });
            } catch (Throwable $e) {
                Log::critical('Mass Refund DB update gagal', [
                    'refund_id'  => $refundId,
                    'order_code' => $order->order_code,
                    'pg_success' => $pg['success'],
                    'error'      => $e->getMessage(),
                ]);
                $results['failed'][] = [
                    'order_code' => $order->order_code,
                    'reason'     => 'Database error: ' . $e->getMessage(),
                ];
                continue;
            }

            if ($pg['success']) {
                $results['success'][] = [
                    'order_code' => $order->order_code,
                    'message'    => "{$pg['message']} (Key: {$refundKey})",
                ];
            } else {
                $results['failed'][] = [
                    'order_code' => $order->order_code,
                    'reason'     => "[HTTP {$pg['http_status']}] {$pg['message']}",
                ];
            }
        }

        return redirect()
            ->route('admin.mass-refund.index')
            ->with('execution_results', $results);
    }

    private function resolveAdminId(): int
    {
        $id = session('admin_user_id') ?? session('admin_id');

        abort_if(
            !$id || !DB::table('users')->where('id', $id)->where('role', 'admin')->exists(),
            403,
            'Sesi admin tidak valid. Silakan login ulang.'
        );

        return (int) $id;
    }

    private function writeApiAuditLog(array $entry): void
    {
        Log::build([
            'driver' => 'single',
            'path'   => storage_path('logs/refund_api.log'),
        ])->info(json_encode($entry, JSON_UNESCAPED_UNICODE));
    }

    private function getRecentApiLogs(int $limit = 10): array
    {
        $path = storage_path('logs/refund_api.log');
        if (!is_file($path)) {
            return [];
        }

        $size = filesize($path);
        $read = min($size, 262144);
        $fh   = fopen($path, 'rb');
        if (!$fh) {
            return [];
        }
        fseek($fh, $size - $read);
        $chunk = (string) fread($fh, $read);
        fclose($fh);

        $lines  = array_filter(explode("\n", trim($chunk)));
        $parsed = [];

        foreach (array_reverse($lines) as $line) {
            if (preg_match('/\{.*\}\s*$/', $line, $matches)) {
                $data = json_decode($matches[0], true);
                if (is_array($data)) {
                    $parsed[] = $data;
                    if (count($parsed) >= $limit) {
                        break;
                    }
                }
            }
        }

        return $parsed;
    }
}
