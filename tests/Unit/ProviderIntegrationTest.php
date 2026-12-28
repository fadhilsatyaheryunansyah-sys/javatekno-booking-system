<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\Customer;
use App\Models\Payment;
use App\Services\Payment\MidtransPaymentService;
use App\Services\WhatsApp\FonnteWhatsAppService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProviderIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_midtrans_sandbox_transaction_request_is_created(): void
    {
        config([
            'services.payment.midtrans.server_key' => 'sandbox-key',
            'services.payment.midtrans.is_production' => false,
        ]);

        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token-test',
                'redirect_url' => 'https://sandbox.midtrans.com/snap/test',
            ], 200),
        ]);

        $booking = new Booking([
            'booking_code' => 'JVK-2026-1001',
            'service_type' => 'travel',
        ]);
        $booking->setRelation('customer', new Customer([
            'name' => 'Owner Demo',
            'whatsapp_number' => '628000000001',
        ]));
        $booking->setRelation('payments', collect([
            new Payment([
                'provider_reference' => 'JVK-PAY-1001',
                'amount' => 100000,
            ]),
        ]));

        $result = app(MidtransPaymentService::class)->createTransaction($booking);

        $this->assertSame('snap-token-test', $result['token']);
        Http::assertSent(fn ($request) => str_contains(
            $request->url(),
            'app.sandbox.midtrans.com/snap/v1/transactions'
        ));
    }

    public function test_fonnte_request_uses_token_and_target(): void
    {
        config(['services.whatsapp.fonnte_token' => 'fonnte-test-token']);

        Http::fake([
            'https://api.fonnte.com/send' => Http::response([
                'status' => true,
                'request_id' => 'WA-TEST-1',
            ], 200),
        ]);

        $result = app(FonnteWhatsAppService::class)->send(
            '628000000001',
            'Pesan tes Javatekno'
        );

        $this->assertSame('WA-TEST-1', $result['request_id']);
        Http::assertSent(function ($request) {
            return $request->url() === 'https://api.fonnte.com/send'
                && $request->hasHeader('Authorization', 'fonnte-test-token')
                && str_contains((string) $request->body(), '628000000001');
        });
    }
}
