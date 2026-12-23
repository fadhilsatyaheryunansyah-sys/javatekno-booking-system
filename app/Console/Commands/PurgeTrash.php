<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Route;
use App\Models\Schedule;
use App\Models\Vehicle;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('app:purge-trash')]
#[Description('Permanently remove soft-deleted operational data older than 30 days')]
class PurgeTrash extends Command
{
    public function handle(): int
    {
        $models = [Vehicle::class, Route::class, Schedule::class, Booking::class];
        foreach ($models as $model) {
            $model::onlyTrashed()
                ->where('deleted_at', '<=', now()->subDays(30))
                ->forceDelete();
        }

        return self::SUCCESS;
    }
}
