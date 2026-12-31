<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_gallery_and_customer_sees_it(): void
    {
        Storage::fake('public');
        $this->seed();
        $admin = User::factory()->create(['is_super_admin' => true, 'is_active' => true]);
        $vehicle = Vehicle::firstOrFail();
        $vehicle->update(['photo_path' => 'vehicles/utama.jpg']);
        $base = "/admin/vehicles/{$vehicle->id}/images";

        $this->actingAs($admin)->post($base, ['images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]])
            ->assertSessionHasNoErrors();
        [$a, $b] = $vehicle->images()->get()->all();

        $this->patch("$base/{$b->id}/move", ['direction' => 'up']);
        $this->assertSame([$b->id, $a->id], $vehicle->images()->pluck('id')->all());

        $newPrimary = $b->path;
        $this->patch("$base/{$b->id}/primary");
        $this->assertSame($newPrimary, $vehicle->fresh()->photo_path);
        $this->assertSame('vehicles/utama.jpg', $b->fresh()->path);

        $this->get("/admin/vehicles/{$vehicle->id}/edit")->assertOk()->assertSee('Galeri foto tambahan');
        $this->get(route('vehicle.show', $vehicle))->assertOk()->assertSee('Foto diperbesar');

        $removed = $a->path;
        $this->delete("$base/{$a->id}");
        Storage::disk('public')->assertMissing($removed);

        $other = Vehicle::where('id', '!=', $vehicle->id)->firstOrFail();
        $this->delete("/admin/vehicles/{$other->id}/images/{$b->id}")->assertNotFound();
    }
}
