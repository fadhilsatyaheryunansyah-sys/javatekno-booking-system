<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\View\View;

class CashPaymentController extends Controller
{
    public function index(): View
    {
        $payments = Payment::with(['booking.customer', 'booking.schedule.route'])
            ->where('method', 'cash')
            ->where('status', 'pending')
            ->latest('id')
            ->get();

        return view('admin.cash-payments', ['payments' => $payments]);
    }
}
