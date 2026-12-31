<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MessageTemplate;
use App\Models\PickupPoint;
use App\Models\Route as TravelRoute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DataController extends Controller
{
    /** Pelanggan digabung per nomor WhatsApp. */
    public function customers(Request $request)
    {
        $like = '%'.mb_strtolower(trim((string) $request->query('q'))).'%';
        $customers = DB::table('customers')
            ->join('bookings', 'bookings.customer_id', '=', 'customers.id')
            ->whereNotNull('bookings.booking_code')
            ->where(fn ($q) => $q->whereRaw('lower(customers.name) like ?', [$like])->orWhere('customers.whatsapp_number', 'like', $like))
            ->groupBy('customers.whatsapp_number')
            ->selectRaw("customers.whatsapp_number, max(customers.name) as name, count(*) as bookings, sum(case when bookings.status = 'confirmed' then bookings.total_amount else 0 end) as total, max(bookings.created_at) as last_at")
            ->orderByDesc('last_at')
            ->paginate(20)
            ->withQueryString();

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
