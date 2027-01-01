<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MessageTemplate;
use App\Models\PickupPoint;
use App\Models\Rental;
use App\Models\Route as TravelRoute;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DataController extends Controller
{
    /** Pelanggan travel, bus, dan rental digabung per nomor WhatsApp. */
    public function customers(Request $request)
    {
        $q = mb_strtolower(trim((string) $request->query('q')));
        $normal = fn (string $number) => preg_replace('/^0/', '62', preg_replace('/\D/', '', $number));

        $bookings = DB::table('customers')->join('bookings', 'bookings.customer_id', '=', 'customers.id')
            ->whereNotNull('bookings.booking_code')
            ->select('customers.name', 'customers.whatsapp_number', 'bookings.status', 'bookings.total_amount as total', 'bookings.created_at')
            ->get()->map(fn ($row) => (array) $row + ['paid' => $row->status === 'confirmed']);
        $rentals = Rental::get()->map(fn (Rental $r) => [
            'name' => $r->name, 'whatsapp_number' => $r->whatsapp_number, 'total' => $r->total,
            'created_at' => $r->created_at->toDateTimeString(),
            'paid' => $r->paid_at !== null && ! in_array($r->status, ['rejected', 'cancelled'], true),
        ]);

        $all = collect($bookings->all())->concat($rentals->all())
            ->groupBy(fn (array $row) => $normal($row['whatsapp_number']))
            ->map(function ($rows, $number) {
                $latest = $rows->sortByDesc('created_at')->first();

                return (object) [
                    'whatsapp_number' => (string) $number, 'name' => $latest['name'], 'bookings' => $rows->count(),
                    'total' => $rows->where('paid', true)->sum('total'), 'last_at' => $latest['created_at'],
                ];
            })
            ->filter(fn ($c) => $q === '' || str_contains(mb_strtolower($c->name), $q) || str_contains($c->whatsapp_number, $normal($q) ?: $q))
            ->sortByDesc('last_at')->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $customers = new LengthAwarePaginator($all->forPage($page, 20)->values(), $all->count(), 20, $page,
            ['path' => $request->url(), 'query' => $request->query()]);

        return view('admin.customers', ['customers' => $customers, 'q' => $request->query('q')]);
    }

    public function pickups(Request $request)
    {
        return view('admin.pickups', [
            'points' => PickupPoint::with('route')->orderBy('route_id')->orderBy('name')->get(),
            'routes' => TravelRoute::orderBy('name')->get(),
            'editing' => $request->query('edit') ? PickupPoint::findOrFail($request->query('edit')) : null,
        ]);
    }

    public function savePickup(Request $request, ?PickupPoint $point = null)
    {
        $data = $request->validate([
            'route_id' => ['required', 'exists:routes,id'],
            'name' => ['required', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
        ($point ?? new PickupPoint)->fill($data + ['active' => $request->boolean('active')])->save();

        return redirect()->route('admin.pickups.index')->with('status', 'Titik jemput disimpan.');
    }

    public function destroyPickup(PickupPoint $point)
    {
        $point->delete();

        return back()->with('status', 'Titik jemput dihapus.');
    }

    public function templates()
    {
        return view('admin.templates', ['saved' => MessageTemplate::pluck('body', 'type')]);
    }

    public function saveTemplates(Request $request)
    {
        $data = $request->validate([
            'templates' => ['required', 'array'],
            // {pesan} wajib agar kode OTP, kode booking, dan nominal tidak hilang.
            'templates.*' => ['nullable', 'string', 'max:1000', 'regex:/\{pesan\}/'],
        ], ['templates.*.regex' => 'Template harus memuat {pesan}.']);

        foreach (MessageTemplate::TYPES as $type => $label) {
            $body = trim((string) ($data['templates'][$type] ?? ''));
            $body === ''
                ? MessageTemplate::where('type', $type)->delete()
                : MessageTemplate::updateOrCreate(['type' => $type], ['body' => $body]);
        }

        return back()->with('status', 'Template disimpan.');
    }
}
