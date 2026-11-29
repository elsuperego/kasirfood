<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Integrasi DOKU Checkout (JOKUL) non-SNAP.
 *
 * Signature dihitung dari Client-Id, Request-Id, Request-Timestamp,
 * Request-Target, dan Digest body sesuai dokumentasi DOKU.
 */
class DokuCheckout
{
    private ?string $clientId;

    private ?string $secretKey;

    public function __construct()
    {
        $this->clientId = config('services.doku.client_id');
        $this->secretKey = config('services.doku.secret_key');
    }

    public function isConfigured(): bool
    {
        return filled($this->clientId) && filled($this->secretKey);
    }

    /**
     * Membuat sesi pembayaran DOKU dan mengembalikan URL checkout.
     *
     * @param  string|array<int, string>|null  $paymentMethod  Channel DOKU (mis. "QRIS", "VIRTUAL_ACCOUNT", array channel, atau null untuk semua channel aktif)
     * @return array{url: string, token_id: string|null, expired_at: string|null, va_number: string|null}
     */
    public function createPayment(Order $order, string|array|null $paymentMethod = null): array
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('Kredensial DOKU belum dikonfigurasi.');
        }

        $requestId = (string) Str::uuid();
        $timestamp = now()->utc()->format('Y-m-d\TH:i:s\Z');

        // Kembali dari DOKU diarahkan ke halaman status pesanan, bukan beranda.
        $returnUrl = route('order.status', $order->order_number);

        $paymentMethods = $this->resolvePaymentMethodTypes($paymentMethod);

        $paymentPayload = [
            'payment_due_date' => (int) config('services.doku.payment_due_date', 15),
        ];

        if ($paymentMethods !== []) {
            $paymentPayload['payment_method_types'] = $paymentMethods;
        }

        $body = [
            'order' => [
                'amount' => (int) $order->total_amount,
                'invoice_number' => $order->order_number,
                'currency' => 'IDR',
                'callback_url' => $returnUrl,
                'callback_url_result' => $returnUrl,
                'auto_redirect' => true,
                'language' => 'ID',
                'line_items' => $order->items->map(fn ($item) => [
                    'id' => (string) $item->product_id,
                    'name' => Str::limit($item->product_name, 255, ''),
                    'quantity' => (int) $item->quantity,
                    'price' => (int) $item->price,
                ])->values()->all(),
            ],
            'payment' => $paymentPayload,
            'customer' => [
                'name' => Str::limit($order->customer_name, 255, ''),
            ],
        ];

        $json = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $path = '/checkout/v1/payment';

        $response = Http::withHeaders([
            'Client-Id' => $this->clientId,
            'Request-Id' => $requestId,
            'Request-Timestamp' => $timestamp,
            'Signature' => 'HMACSHA256='.$this->signature($requestId, $timestamp, $path, $this->digest($json)),
            'Accept' => 'application/json',
        ])->withBody($json, 'application/json')
            ->timeout(30)
            ->post(rtrim((string) config('services.doku.checkout_url'), '/').$path);

        if ($response->failed()) {
            $responseBody = $response->json() ?? $response->body();
            Log::error('DOKU checkout failed', [
                'status' => $response->status(),
                'response' => $responseBody,
                'order_number' => $order->order_number,
                'payment_method_types' => $paymentMethods,
            ]);

            $messages = $response->json('error_messages')
                ?? $response->json('message')
                ?? ['HTTP '.$response->status()];

            throw new RuntimeException('DOKU menolak pembuatan pembayaran: '.implode(' ', (array) $messages));
        }

        // DOKU bisa mengembalikan URL di payment.url atau payment.redirect_url
        $url = $response->json('response.payment.url')
            ?? $response->json('response.payment.redirect_url');

        if (! is_string($url) || $url === '') {
            throw new RuntimeException('DOKU tidak mengembalikan URL pembayaran.');
        }

        // Ambil VA number jika payment method Virtual Account
        $vaNumber = null;
        $isVa = collect($paymentMethods)->contains(fn (string $m) => str_contains($m, 'VIRTUAL_ACCOUNT'));
        if ($isVa) {
            $vaNumber = $response->json('response.payment.va_number')
                ?? $response->json('response.payment.virtual_account_number')
                ?? $response->json('response.payment.va');
        }

        return [
            'url' => $url,
            'token_id' => $response->json('response.payment.token_id'),
            'expired_at' => $response->json('response.payment.expired_date'),
            'va_number' => $vaNumber,
        ];
    }

    /**
     * Menentukan daftar `payment_method_types` untuk DOKU Checkout.
     *
     * @param  string|array<int, string>|null  $paymentMethod
     * @return array<int, string>
     */
    private function resolvePaymentMethodTypes(string|array|null $paymentMethod): array
    {
        if (is_array($paymentMethod)) {
            return array_values(array_filter(array_map('trim', $paymentMethod)));
        }

        if ($paymentMethod === null || trim($paymentMethod) === '') {
            return array_values(array_filter((array) config('services.doku.payment_methods', [])));
        }

        $normalized = strtoupper(trim($paymentMethod));

        if ($normalized === 'VA' || $normalized === 'VIRTUAL_ACCOUNT') {
            return [
                'VIRTUAL_ACCOUNT_BCA',
                'VIRTUAL_ACCOUNT_BNI',
                'VIRTUAL_ACCOUNT_BRI',
                'VIRTUAL_ACCOUNT_BANK_MANDIRI',
                'VIRTUAL_ACCOUNT_DOKU',
            ];
        }

        return [$normalized];
    }

    /**
     * Query payment channel yang tersedia & aktif di merchant DOKU.
     * Dipakai untuk debug: cek channel mana yang benar-benar aktif di sandbox.
     *
     * @return array<int, array<string, mixed>>
     */
    public function availablePaymentMethods(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $requestId = (string) Str::uuid();
        $timestamp = now()->utc()->format('Y-m-d\TH:i:s\Z');
        $path = '/checkout/v1/payment-methods';

        $response = Http::withHeaders([
            'Client-Id' => $this->clientId,
            'Request-Id' => $requestId,
            'Request-Timestamp' => $timestamp,
            'Signature' => 'HMACSHA256='.$this->signature($requestId, $timestamp, $path, $this->digest('')),
            'Accept' => 'application/json',
        ])->get(rtrim((string) config('services.doku.checkout_url'), '/').$path);

        if ($response->failed()) {
            Log::warning('DOKU payment-methods query failed', [
                'status' => $response->status(),
                'response' => $response->json() ?? $response->body(),
            ]);

            return [];
        }

        return (array) ($response->json('response.payment_methods') ?? $response->json('payment_methods') ?? []);
    }

    /**
     * Memeriksa status transaksi terbaru langsung ke API DOKU (`GET /orders/v1/status/{invoice_number}`).
     * Berguna saat webhook belum masuk (termasuk testing di localhost/sandbox).
     *
     * @return array{status: string|null, order_status: string|null, amount: int|null, va_number: string|null}|null
     */
    public function checkStatus(string $invoiceNumber): ?array
    {
        if (! $this->isConfigured() || trim($invoiceNumber) === '') {
            return null;
        }

        $requestId = (string) Str::uuid();
        $timestamp = now()->utc()->format('Y-m-d\TH:i:s\Z');
        $path = '/orders/v1/status/'.rawurlencode($invoiceNumber);

        try {
            $response = Http::withHeaders([
                'Client-Id' => $this->clientId,
                'Request-Id' => $requestId,
                'Request-Timestamp' => $timestamp,
                'Signature' => 'HMACSHA256='.$this->signature($requestId, $timestamp, $path),
                'Accept' => 'application/json',
            ])->timeout(20)
                ->get(rtrim((string) config('services.doku.checkout_url'), '/').$path);
        } catch (\Throwable $e) {
            Log::warning('DOKU checkStatus request failed', [
                'invoice_number' => $invoiceNumber,
                'message' => $e->getMessage(),
            ]);

            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $amount = $response->json('order.amount');

        return [
            'status' => strtoupper((string) $response->json('transaction.status', '')) ?: null,
            'order_status' => strtoupper((string) $response->json('order.status', '')) ?: null,
            'amount' => is_numeric($amount) ? (int) round((float) $amount) : null,
            'va_number' => $response->json('virtual_account_info.virtual_account_number') ?: null,
        ];
    }

    /**
     * Memverifikasi signature HTTP Notification dari DOKU.
     */
    public function verifyNotification(Request $request): bool
    {
        if (! $this->isConfigured()) {
            return false;
        }

        $clientId = (string) $request->header('Client-Id');
        $requestId = (string) $request->header('Request-Id');
        $timestamp = (string) $request->header('Request-Timestamp');
        $signature = (string) $request->header('Signature');

        if ($clientId === '' || $requestId === '' || $timestamp === '' || $signature === '') {
            return false;
        }

        if (! hash_equals((string) $this->clientId, $clientId)) {
            return false;
        }

        $target = '/'.ltrim($request->path(), '/');
        $digest = $this->digest($request->getContent());
        $expected = 'HMACSHA256='.$this->signature($requestId, $timestamp, $target, $digest);

        return hash_equals($expected, $signature);
    }

    private function signature(string $requestId, string $timestamp, string $target, ?string $digest = null): string
    {
        $lines = [
            'Client-Id:'.$this->clientId,
            'Request-Id:'.$requestId,
            'Request-Timestamp:'.$timestamp,
            'Request-Target:'.$target,
        ];

        if ($digest !== null) {
            $lines[] = 'Digest:'.$digest;
        }

        $payload = implode("\n", $lines);

        return base64_encode(hash_hmac('sha256', $payload, (string) $this->secretKey, true));
    }

    private function digest(string $body): string
    {
        return base64_encode(hash('sha256', $body, true));
    }
}
