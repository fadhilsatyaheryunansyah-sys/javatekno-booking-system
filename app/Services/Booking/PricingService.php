<?php

namespace App\Services\Booking;

use App\Models\Route;
use App\Models\Tariff;

class PricingService
{
    /** Tarif yang berlaku hari ini untuk rute dan jenis kendaraan. */
    public function tariff(Route $route, int $vehicleTypeId): ?Tariff
    {
        $today = now()->toDateString();

        return $route->tariffs()
            ->where('vehicle_type_id', $vehicleTypeId)
            ->where('valid_from', '<=', $today)
            ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $today))
            ->latest('valid_from')
            ->first();
    }

    /** @return array<int,int> harga termurah per ID jenis kendaraan. */
    public function lowestByVehicleType(): array
    {
        $today = now()->toDateString();

        return Tariff::query()
            ->where('valid_from', '<=', $today)
            ->where(fn ($query) => $query->whereNull('valid_until')->orWhere('valid_until', '>=', $today))
            ->selectRaw('vehicle_type_id, MIN(price_per_seat) as price')
            ->groupBy('vehicle_type_id')
            ->pluck('price', 'vehicle_type_id')
            ->map(fn ($price) => (int) $price)
            ->all();
    }
}
