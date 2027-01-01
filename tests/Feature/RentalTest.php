<?php

namespace Tests\Feature;

use App\Models\Rental;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RentalTest extends TestCase
{
    use RefreshDatabase;

    public function test_rental_flow_blocks_overlap_and_confirms_after_payment(): void
    {
        $this->seed();
        \Illuminate\Support\Facades\Queue::fake();
        $admin = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
        $car = Vehicle::firstOrFail();
        $this->actingAs($admin)->post("/admin/rentals/vehicles/{$car->id}/price", ['rental_price_per_day' => 500000])->assertSessionHasNoErrors();

        $data = ['name' => 'Budi', 'whatsapp_number' => '081234567890', 'id_number' => '3502000000000001',
            'license_number' => '123456789012', 'start_at' => now('Asia/Jakarta')->addMonths(3)->format('Y-m-d\TH:i'), 'days' => 2, 'website' => '', 'email' => '', 'delivery_address' => ''];
        $this->get('/rental')->assertOk()->assertSee($car->name);
        $this->get("/rental/{$car->id}")->assertOk();
        $this->post("/rental/{$car->id}", $data)->assertSessionHasNoErrors();
        $rental = Rental::firstOrFail();
        $this->assertSame(1000000, (int) $rental->total);
        $this->post("/rental/{$car->id}", $data)->assertSessionHasErrors('start_at');

        Http::fake([
            '*/snap/v1/transactions' => Http::response(['redirect_url' => 'https://example.test/pay'], 201),
            '*/status' => Http::response(['transaction_status' => 'settlement', 'gross_amount' => '1000000.00']),
        ]);
        $this->post("/rental/pesanan/{$rental->id}/bayar")->assertRedirect('https://example.test/pay');
        $this->get("/rental/pesanan/{$rental->id}")->assertOk()->assertSee('Terkonfirmasi');

        $this->post("/admin/rentals/{$rental->id}/start")->assertSessionHasNoErrors();
        $this->assertSame('ongoing', $rental->fresh()->status);
        $this->get('/admin/rentals')->assertOk()->assertSee($rental->code);
        $this->get('/admin/customers')->assertOk()->assertSee('Budi')->assertSee('Rp1.000.000');
        $this->get('/admin')->assertOk()->assertSee('pendapatan Rp1.000.000')->assertSee('Data Pelanggan');
        $today = now()->toDateString();
        $this->get("/admin/reports/export?type=rental&from=$today&to=$today")->assertOk();
        $this->flushSession();
        auth()->logout();
        $this->get('/')->assertDontSee('Akses admin');
        $this->get("/rental/pesanan/{$rental->id}")->assertForbidden();
    }
}
