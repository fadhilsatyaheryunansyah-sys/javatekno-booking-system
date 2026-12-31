<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rental;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class RentalController extends Controller
{
    /** aksi => [status asal, status tujuan, pesan WhatsApp] */
    private const ACTIONS = [
        'verify' => [['awaiting_verification'], 'confirmed', 'pembayaran terverifikasi, sewa terkonfirmasi.'],
        'start' => [['confirmed'], 'ongoing', 'mobil sudah diserahkan. Selamat jalan.'],
        'finish' => [['ongoing'], 'completed', 'sewa selesai. Terima kasih.'],
        'reject' => [['pending_payment', 'awaiting_verification', 'confirmed'], 'rejected', 'pesanan ditolak'],
    ];

    public function index()
    {
        return view('rental.admin', [
            'rentals' => Rental::with('vehicle')->latest('id')->paginate(20),
            'vehicles' => Vehicle::orderBy('name')->get(),
        ]);
    }

    public function price(Request $request, Vehicle $vehicle)
    {
        $data = $request->validate(['rental_price_per_day' => ['nullable', 'integer', 'min:10000', 'max:100000000']]);
        $vehicle->forceFill($data)->save();

        return back()->with('status', 'Harga sewa disimpan.');
    }

    public function action(Request $request, Rental $rental, string $action)
    {
        [$from, $to, $message] = self::ACTIONS[$action] ?? abort(404);
        $note = $action === 'reject' ? $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'] : null;
        $updated = Rental::whereKey($rental->id)->whereIn('status', $from)
            ->update(['status' => $to] + ($note ? ['admin_note' => $note] : []) + ($action === 'verify' ? ['paid_at' => now()] : []));
        if (! $updated) {
            return back()->withErrors(['rental' => 'Status sewa sudah berubah.']);
        }
        $rental->notifyCustomer($note ? "$message: $note. Jika sudah membayar, dana dikembalikan oleh admin." : $message);

        return back()->with('status', 'Status sewa diperbarui.');
    }

    public function proof(Rental $rental)
    {
        abort_unless($rental->proof_path && Storage::disk('local')->exists($rental->proof_path), 404);

        return Storage::disk('local')->response($rental->proof_path);
    }
}
