<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\MidtransRefundService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Throwable;

class MassRefundDisputeController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('refunds')
            ->join('orders', 'refunds.order_id', '=', 'orders.id')
            ->join('events', 'refunds.event_id', '=', 'events.id')
            ->leftJoin('payments', 'orders.id', '=', 'payments.order_id')
            ->select(
                'refunds.id',
                'refunds.order_id',
                'refunds.event_id',
                'refunds.amount',
                'refunds.reason',
                'refunds.status',
                'refunds.gateway_refund_id',
                'refunds.created_at',
                'refunds.updated_at',
                'orders.order_code',
                'orders.customer_name',
                'orders.customer_email',
                'orders.grand_total',
                'orders.status as order_status',
                'events.title as event_title',
                DB::raw("COALESCE(payments.payment_method, orders.payment_method, 'midtrans') as payment_method")
            )
            ->orderByRaw("CASE WHEN refunds.status IN ('requested', 'disputed') THEN 0 ELSE 1 END")
            ->orderByDesc('refunds.created_at');

        if ($request->filled('category')) {
            $query->where('refunds.type', $request->category === 'dispute' ? 'dispute' : 'refund');
        }

        if ($request->filled('status') && in_array($request->status, ['requested', 'disputed', 'refunded', 'failed', 'rejected'], true)) {
            $query->where('refunds.status', $request->status);
        }

        $items = $query->paginate(15)->withQueryString();

        $eligiblePaidOrders = DB::table('orders')
            ->join('events', 'orders.event_id', '=', 'events.id')
            ->leftJoin('refunds', 'orders.id', '=', 'refunds.order_id')
            ->where('orders.status', 'paid')
            ->whereNull('refunds.id')
            ->select(
                'orders.id',
                'orders.order_code',
                'orders.customer_name',
                'orders.grand_total',
                'events.title as event_title'
            )
            ->orderByDesc('orders.id')
            ->get();

        $logs = $this->getRecentApiLogs(10);

        return view('admin.mass-refund.index', compact('items', 'eligiblePaidOrders', 'logs'));
    }

    public function show(int $id)
    {
        $item = DB::table('refunds')
            ->join('orders', 'refunds.order_id', '=', 'orders.id')
            ->join('events', 'refunds.event_id', '=', 'events.id')
            ->leftJoin('payments', 'orders.id', '=', 'payments.order_id')
            ->where('refunds.id', $id)
            ->select(
                'refunds.*',
                'orders.order_code',
                'orders.customer_name',
                'orders.customer_email',
                'orders.customer_phone',
                'orders.grand_total',
                'orders.status as order_status',
                'events.title as event_title',
                'events.venue_name',
                'events.start_time',
                'payments.transaction_id as pg_transaction_id',
                'payments.raw_response as pg_raw_response',
                DB::raw("COALESCE(payments.payment_method, orders.payment_method, 'midtrans') as payment_method")
            )
            ->first();

        if (!$item) {
            return response()->json(['message' => 'Data refund/sengketa tidak ditemukan.'], 404);
        }

        $tickets = DB::table('e_tickets')
            ->where('order_id', $item->order_id)
            ->select('ticket_code', 'attendee_name', 'status', 'checked_in_at')
            ->get();

        return response()->json([
            'refund'  => $item,
            'tickets' => $tickets,
        ]);
    }

    public function queueFromOrder(Request $request)
    {
        $validated = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'type'     => ['required', 'in:requested,disputed'],
            'reason'   => ['required', 'string', 'max:500'],
        ]);

        $order = DB::table('orders')->where('id', $validated['order_id'])->first();

        if (!$order || $order->status !== 'paid') {
            return back()->withErrors(['order_id' => 'Hanya order berstatus paid yang dapat diajukan refund/sengketa.']);
        }

        $exists = DB::table('refunds')->where('order_id', $order->id)->exists();
        if ($exists) {
            return back()->withErrors(['order_id' => "Order {$order->order_code} sudah ada di daftar antrean."]);
        }

        $prefix = $validated['type'] === 'disputed' ? '[SENGKETA] ' : '';

        DB::table('refunds')->insert([
            'order_id'   => $order->id,
            'event_id'   => $order->event_id,
            'type'       => $validated['type'] === 'disputed' ? 'dispute' : 'refund',
            'amount'     => $order->grand_total,
            'reason'     => $validated['reason'],          // tanpa prefix [SENGKETA]
            'status'     => $validated['type'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return redirect()
            ->route('admin.mass-refund.index')
            ->with('status_message', "Order {$order->order_code} berhasil ditambahkan ke antrean.");
    }

    public function execute(Request $request, MidtransRefundService $midtrans)
    {
        $validated = $request->validate([
            'selected_ids'   => ['required', 'array', 'min:1', 'max:10'],   // batasi batch
            'selected_ids.*' => ['integer', 'distinct'],
            'decision'       => ['required', 'in:approve_refund,reject_dispute'],
            'admin_note'     => ['nullable', 'string', 'max:250'],
        ]);

        set_time_limit(180);
        $adminId = $this->resolveAdminId();
        $results = ['success' => [], 'failed' => []];
        $fail = fn($code, $why) => $results['failed'][] = ['order_code' => $code, 'reason' => $why];

        foreach ($validated['selected_ids'] as $id) {
            $trx = DB::table('refunds')
                ->join('orders', 'refunds.order_id', '=', 'orders.id')
                ->where('refunds.id', $id)
                ->select('refunds.*', 'orders.order_code', 'orders.status as order_status')
                ->first();

            if (!$trx) {
                $fail("ID #{$id}", 'Data tidak ditemukan.');
                continue;
            }

            $prev = $trx->status;
            if (!in_array($prev, ['requested', 'disputed', 'failed'], true)) {
                $fail($trx->order_code, "Status '{$prev}' tidak dapat diproses.");
                continue;
            }

            // Klaim atomik: hanya satu proses yang bisa mengambil baris ini
            $claimed = DB::table('refunds')->where('id', $id)->where('status', $prev)
                ->update(['status' => 'processing', 'updated_at' => now()]);
            if (!$claimed) {
                $fail($trx->order_code, 'Sedang diproses oleh admin lain.');
                continue;
            }

            $revert = fn() => DB::table('refunds')->where('id', $id)->update(['status' => $prev, 'updated_at' => now()]);

            // ===== TOLAK =====
            if ($validated['decision'] === 'reject_dispute') {
                $note = $validated['admin_note'] ?: 'Pengajuan ditolak oleh Admin';
                DB::table('refunds')->where('id', $id)->update([
                    'status' => 'rejected',
                    'admin_note' => $note,
                    'processed_by' => $adminId,
                    'processed_at' => now(),
                    'updated_at' => now(),
                ]);
                $this->writeApiAuditLog([
                    'timestamp' => now()->toDateTimeString(),
                    'admin_id' => $adminId,
                    'refund_id' => $id,
                    'order_code' => $trx->order_code,
                    'action_type' => 'reject_dispute',
                    'http_status' => '-',
                    'is_success' => true,
                    'is_pg_call' => false,
                    'message' => $note,
                ]);
                $results['success'][] = ['order_code' => $trx->order_code, 'message' => 'Pengajuan ditolak.'];
                continue;
            }

            // ===== VALIDASI BISNIS =====
            if ($trx->order_status !== 'paid') {
                $revert();
                $fail($trx->order_code, "Status order '{$trx->order_status}', bukan 'paid'.");
                continue;
            }
            if ((float) $trx->amount <= 0) {
                $revert();
                $fail($trx->order_code, 'Nominal refund tidak valid.');
                continue;
            }
            $hasUsedTicket = DB::table('e_tickets')->where('order_id', $trx->order_id)->where('status', 'used')->exists();
            if ($trx->type === 'refund' && $hasUsedTicket) {
                $revert();
                $fail($trx->order_code, 'E-ticket sudah dipakai check-in; hanya bisa diproses sebagai Sengketa.');
                continue;
            }

            // ===== PANGGIL MIDTRANS (di luar DB transaction) =====
            $refundKey = 'RFND-' . $trx->order_code . '-' . now()->format('YmdHis');
            $pg = $midtrans->executeRefund($trx->order_code, $refundKey, $trx->amount, $validated['admin_note'] ?: $trx->reason);

            $audit = [
                'timestamp' => now()->toDateTimeString(),
                'admin_id' => $adminId,
                'refund_id' => $id,
                'order_code' => $trx->order_code,
                'refund_key' => $refundKey,
                'action_type' => $trx->type === 'dispute' ? 'dispute_refund' : 'mass_refund',
                'endpoint' => $pg['endpoint'],
                'request' => $pg['request_payload'],
                'http_status' => $pg['http_status'],
                'response' => $pg['response_body'],
                'is_success' => $pg['success'],
                'is_pg_call' => true,
                'message' => $pg['message'],
            ];
            $this->writeApiAuditLog($audit);   // tulis SEBELUM update DB

            try {
                DB::transaction(function () use ($trx, $id, $pg, $refundKey, $adminId, $validated) {
                    $common = [
                        'refund_key' => $refundKey,
                        'admin_note' => $validated['admin_note'] ?? null,
                        'gateway_response' => json_encode($pg['response_body']),
                        'processed_by' => $adminId,
                        'processed_at' => now(),
                        'updated_at' => now(),
                    ];

                    if ($pg['success']) {
                        DB::table('refunds')->where('id', $id)->update($common + [
                            'status' => 'refunded',
                            'gateway_refund_id' => (string) ($pg['response_body']['refund_chargeback_id'] ?? $refundKey),
                        ]);
                        DB::table('orders')->where('id', $trx->order_id)->update(['status' => 'refunded', 'updated_at' => now()]);
                        DB::table('payments')->where('order_id', $trx->order_id)->update(['status' => 'refunded', 'updated_at' => now()]);
                        // jangan menimpa tiket 'used' (jejak check-in)
                        DB::table('e_tickets')->where('order_id', $trx->order_id)->where('status', 'valid')
                            ->update(['status' => 'refunded', 'updated_at' => now()]);
                    } else {
                        DB::table('refunds')->where('id', $id)->update($common + ['status' => 'failed']);
                    }
                });
            } catch (Throwable $e) {
                // PG sukses tapi DB gagal => biarkan 'processing' agar tidak bisa dieksekusi ulang
                if (!$pg['success']) {
                    DB::table('refunds')->where('id', $id)->update(['status' => 'failed', 'updated_at' => now()]);
                }
                Log::critical('Refund DB update gagal', ['refund_id' => $id, 'pg_success' => $pg['success'], 'error' => $e->getMessage()]);
                $fail($trx->order_code, 'Database error: ' . $e->getMessage() . ($pg['success'] ? ' (PG SUDAH refund, cek manual!)' : ''));
                continue;
            }

            $pg['success']
                ? $results['success'][] = ['order_code' => $trx->order_code, 'message' => "{$pg['message']} (Key: {$refundKey})"]
                : $fail($trx->order_code, "[HTTP {$pg['http_status']}] {$pg['message']}");
        }

        return redirect()->route('admin.mass-refund.index')->with('execution_results', $results);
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
        if (!File::exists($path)) {
            return [];
        }

        $lines  = array_filter(explode("\n", trim(File::get($path))));
        $lines  = array_slice(array_reverse($lines), 0, $limit);
        $parsed = [];

        foreach ($lines as $line) {
            if (preg_match('/\{.*\}$/', $line, $matches)) {
                $data = json_decode($matches[0], true);
                if (is_array($data)) {
                    $parsed[] = $data;
                }
            }
        }

        return $parsed;
    }
}
