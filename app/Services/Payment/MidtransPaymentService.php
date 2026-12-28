<?php

namespace App\Services\Payment;

use App\Models\Booking;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransPaymentService
{
    public function createTransaction(Booking $booking): array
    {
        $serverKey = (string) config('services.payment.midtrans.server_key');
        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $production = (bool) config('services.payment.midtrans.is_production');
        $endpoint = $production
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $payment = $booking->relationLoaded('payments')
            ? $booking->getRelation('payments')->sortByDesc('created_at')->first()
            : $booking->payments()->latest()->first();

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
                    'finish' => config('app.url').'/search',
                    'error' => config('app.url').'/search',
                    'pending' => config('app.url').'/search',
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Midtrans gagal membuat transaksi: '.$response->body());
        }

        return $response->json();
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
