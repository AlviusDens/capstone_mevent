<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class MidtransRefundService
{
    /** Metode pembayaran yang mendukung refund via API Midtrans. */
    private const REFUNDABLE_TYPES = ['credit_card', 'gopay', 'shopeepay', 'qris', 'kredivo', 'akulaku'];

    protected string $baseUrl;
    protected string $serverKey;

    public function __construct()
    {
        // Key ada di config/midtrans.php (bukan services.php)
        $this->serverKey = (string) config('midtrans.server_key');
        $this->baseUrl   = config('midtrans.is_production', false)
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    /**
     * Cek status transaksi di Midtrans berdasarkan order_id (= orders.order_code).
     */
    public function getStatus(string $orderCode): array
    {
        try {
            $res = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->get("{$this->baseUrl}/{$orderCode}/status");

            return $res->json() ?? [
                'status_code'    => (string) $res->status(),
                'status_message' => $res->body(),
            ];
        } catch (Throwable $e) {
            return ['status_code' => '500', 'status_message' => $e->getMessage()];
        }
    }

    /**
     * Refund transaksi ke Midtrans. Sebelum refund, status transaksi dicek lebih dulu.
     */
    public function executeRefund(string $orderCode, string $refundKey, float|int $amount, string $reason): array
    {
        $endpoint = "{$this->baseUrl}/{$orderCode}/refund";
        $payload  = [
            'refund_key' => $refundKey,
            'amount'     => (int) round((float) $amount),
            'reason'     => mb_substr($reason, 0, 250),
        ];

        // 1) Pre-check ke Midtrans
        $status = $this->getStatus($orderCode);
        $code   = (string) ($status['status_code'] ?? '');

        if ($code === '404') {
            return $this->result(
                false,
                404,
                $endpoint,
                $payload,
                $status,
                'Transaksi tidak ditemukan di Midtrans. Pastikan order_code sama dengan order_id yang dikirim saat membuat Snap token.'
            );
        }
        if ($code === '401') {
            return $this->result(
                false,
                401,
                $endpoint,
                $payload,
                $status,
                'Server key Midtrans ditolak (401). Periksa MIDTRANS_SERVER_KEY di .env lalu jalankan php artisan config:clear.'
            );
        }
        if (!in_array($code, ['200', '201'], true)) {
            return $this->result(
                false,
                502,
                $endpoint,
                $payload,
                $status,
                'Gagal mengecek status transaksi: ' . ($status['status_message'] ?? '-')
            );
        }

        $trxStatus   = (string) ($status['transaction_status'] ?? '');
        $paymentType = (string) ($status['payment_type'] ?? '');

        if (in_array($trxStatus, ['refund', 'partial_refund'], true)) {
            return $this->result(
                true,
                200,
                $endpoint,
                $payload,
                $status,
                'Transaksi sudah berstatus refund di Midtrans (disinkronkan).'
            );
        }
        if (!in_array($paymentType, self::REFUNDABLE_TYPES, true)) {
            return $this->result(
                false,
                412,
                $endpoint,
                $payload,
                $status,
                "Metode '{$paymentType}' tidak mendukung refund via API. Lakukan refund manual."
            );
        }
        if ($trxStatus !== 'settlement') {
            return $this->result(
                false,
                412,
                $endpoint,
                $payload,
                $status,
                "Status transaksi di Midtrans '{$trxStatus}'. Refund hanya bisa untuk status 'settlement'."
            );
        }

        // 2) Eksekusi refund
        try {
            $response   = Http::withBasicAuth($this->serverKey, '')
                ->acceptJson()
                ->asJson()
                ->timeout(15)
                ->post($endpoint, $payload);

            $body       = $response->json() ?? ['raw_body' => $response->body()];
            $statusCode = (string) ($body['status_code'] ?? $response->status());

            // Midtrans kadang membalas HTTP 200 dengan status_code 4xx di body.
            $ok = $response->successful() && in_array($statusCode, ['200', '201'], true);

            return $this->result(
                $ok,
                $response->status(),
                $endpoint,
                $payload,
                $body,
                $body['status_message'] ?? ($ok ? 'Refund berhasil diproses di Midtrans' : 'Gagal memproses refund di PG')
            );
        } catch (Throwable $e) {
            return $this->result(
                false,
                500,
                $endpoint,
                $payload,
                ['exception' => $e->getMessage()],
                'Koneksi ke Payment Gateway gagal: ' . $e->getMessage()
            );
        }
    }

    private function result(bool $ok, int $http, string $endpoint, array $payload, array $body, string $message): array
    {
        return [
            'success'         => $ok,
            'http_status'     => $http,
            'endpoint'        => $endpoint,
            'request_payload' => $payload,
            'response_body'   => $body,
            'message'         => $message,
        ];
    }
}
