<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/** Menyajikan foto kendaraan tanpa perlu `php artisan storage:link`. */
class MediaController extends Controller
{
    public function show(string $path)
    {
        abort_unless(Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path, null, ['Cache-Control' => 'public, max-age=86400']);
    }
}
