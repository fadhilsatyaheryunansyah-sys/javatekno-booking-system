<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Audit\AuditService;
use App\Services\Payment\ManualPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

/** Pembayaran manual: tunai di loket dan transfer bank dengan bukti. */
class CashPaymentController extends Controller
{
    public function index(): View
    {
        $payments = Payment::with(['booking.customer', 'booking.schedule.route'])
            ->whereIn('method', ['cash', 'transfer'])
            ->whereIn('status', ['pending', 'awaiting_verification'])
            ->latest('id')
            ->get();

        return view('admin.cash-payments', ['payments' => $payments]);
    }

    public function proof(Payment $payment)
    {
        abort_unless($payment->proof_path && Storage::disk('local')->exists($payment->proof_path), 404);

        return Storage::disk('local')->response($payment->proof_path);
    }

    public function verify(Request $request, Payment $payment, ManualPaymentService $manual, AuditService $audit)
    {
        abort_unless($payment->method === 'transfer', 404);
        $before = $payment->booking->only(['status', 'total_amount']);

        try {
            $result = $manual->confirm($payment, $request->user());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['verify' => $exception->getMessage()]);
        }

        $audit->record($request, 'verify_transfer_payment', 'booking', $payment->booking_id, $before, $payment->booking->fresh()->only(['status', 'total_amount']));

        return back()->with('status', $result === 'settlement'
            ? 'Pelunasan transfer diverifikasi.'
            : 'Transfer diverifikasi dan tiket diterbitkan.');
    }

    public function reject(Request $request, Payment $payment, ManualPaymentService $manual, AuditService $audit)
    {
        abort_unless($payment->method === 'transfer', 404);
        $validated = $request->validate(['reason' => ['required', 'string', 'max:200']]);

        try {
            $manual->reject($payment, $validated['reason']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['verify' => $exception->getMessage()]);
        }

        $audit->record($request, 'reject_transfer_payment', 'booking', $payment->booking_id, [], ['reason' => $validated['reason']]);

        return back()->with('status', 'Bukti transfer ditolak dan pelanggan diberi tahu.');
    }
}
