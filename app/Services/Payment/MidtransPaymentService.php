<?php

namespace App\Services\Payment;

use App\Models\Booking;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransPaymentService
{
    public function createTransaction(Booking $booking, ?Payment $payment = null): array
    {
        $serverKey = (string) config('services.payment.midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $production = (bool) config('services.payment.midtrans.is_production');
        $endpoint = $production
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $payment ??= $booking->relationLoaded('payments')
            ? $booking->getRelation('payments')->sortByDesc('id')->first()
            : $booking->payments()->latest('id')->first();

        if (! $payment) {
            throw new RuntimeException('Payment untuk booking belum dibuat.');
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post($endpoint, [
                'transaction_details' => [
                    'order_id' => (string) $payment->provider_reference,
                    'gross_amount' => (int) $payment->amount,
                ],
                'customer_details' => [
                    'first_name' => $booking->customer->name,
                    'phone' => $booking->customer->whatsapp_number,
                ],
                'item_details' => [[
                    'id' => $booking->booking_code,
                    'price' => (int) $payment->amount,
                    'quantity' => 1,
                    'name' => 'Javatekno '.($booking->service_type === 'travel' ? 'Travel' : 'Bus'),
                ]],
                'callbacks' => [
                    'finish' => url('/payment/'.$booking->id),
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Midtrans gagal membuat transaksi: '.$response->body());
        }

        return $response->json();
    }

    /** Null bila transaksi belum dipilih metode bayarnya (Midtrans menjawab 404). */
    public function status(string $orderId): ?array
    {
        $base = config('services.payment.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        $data = Http::withBasicAuth((string) config('services.payment.midtrans.server_key'), '')
            ->acceptJson()
            ->timeout(10)
            ->get($base.'/v2/'.rawurlencode($orderId).'/status')
            ->json();

        return isset($data['transaction_status'], $data['gross_amount']) ? $data : null;
    }

    public function toPayload(array $data): array
    {
        $transaction = (string) ($data['transaction_status'] ?? '');
        $status = match ($transaction) {
            'capture' => ($data['fraud_status'] ?? '') === 'challenge' ? 'pending' : 'paid',
            'settlement' => 'paid',
            'deny', 'cancel', 'expire', 'failure' => 'failed',
            default => 'pending',
        };
        $orderId = (string) ($data['order_id'] ?? '');

        return [
            // Satu transaksi mengirim beberapa status, jadi status ikut dalam ID event.
            'event_id' => ($data['transaction_id'] ?? $orderId).':'.$status,
            'provider_reference' => $orderId,
            'booking_code' => null,
            'status' => $status,
            'amount' => (int) ($data['gross_amount'] ?? 0),
            'currency' => 'IDR',
        ];
    }

    public function verifySignature(array $payload): bool
    {
        $serverKey = (string) config('services.payment.midtrans.server_key');
        if ($serverKey === '' || ! isset($payload['order_id'], $payload['status_code'], $payload['gross_amount'], $payload['signature_key'])) {
            return false;
        }

        $expected = hash('sha512',
            $payload['order_id'].$payload['status_code'].($payload['gross_amount'] ?? '').$serverKey
        );

        return hash_equals($expected, (string) $payload['signature_key']);
    }
}
