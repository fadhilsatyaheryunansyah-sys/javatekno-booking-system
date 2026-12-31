<?php

namespace Tests\Feature;

use App\Models\TicketScan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TicketScannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_unknown_ticket_is_rejected_and_logged(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);

        $this->actingAs($admin)->get('/admin/check-in?code=JVK-TIDAK-ADA')
            ->assertOk()->assertSee('TIDAK VALID')->assertSee('Tiket tidak ditemukan.');
        $this->assertSame(1, TicketScan::where('result', 'invalid')->count());

        $this->actingAs($admin)->get('/admin/check-in/history?result=invalid')
            ->assertOk()->assertSee('Tiket tidak ditemukan.');
    }

    public function test_guest_cannot_open_history(): void
    {
        $this->get('/admin/check-in/history')->assertRedirect('/login');
    }
}
