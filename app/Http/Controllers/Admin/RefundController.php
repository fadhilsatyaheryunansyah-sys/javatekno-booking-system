<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Refund;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RefundController extends Controller
{
    public function index(): View
    {
        return view('admin.refunds', ['refunds' => Refund::with('booking')->latest()->paginate(20)]);
    }

    public function store(Request $request, Booking $booking)
    {
        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:'.$booking->total_amount],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $refund = Refund::create([
            'booking_id' => $booking->id,
            'amount' => $validated['amount'],
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return back()->with('status', 'Refund dicatat dan menunggu pemrosesan provider.');
    }
}
