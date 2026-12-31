<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_current_promos_are_shown(): void
    {
        $this->seed();
        $admin = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
        $this->actingAs($admin)->post('/admin/posts', ['type' => 'promo', 'title' => 'Promo Berjalan', 'body' => 'Isi', 'active' => 1])
            ->assertSessionHasNoErrors();
        $old = Post::create(['type' => 'promo', 'title' => 'Promo Lama', 'body' => 'Isi', 'ends_at' => now()->subDays(3), 'active' => true]);

        $this->get('/')->assertOk()->assertSee('Promo Berjalan')->assertDontSee('Promo Lama');
        $this->get('/promo')->assertOk()->assertSee('Promo Berjalan');
        $this->get("/konten/{$old->id}")->assertNotFound();
        $this->get('/admin/posts')->assertOk();
    }
}
