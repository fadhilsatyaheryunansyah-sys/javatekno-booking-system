<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\Trip;
use Illuminate\Http\Request;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('admin.reports');
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:booking,payment,departure,refund,rental'],
            'from' => ['required', 'date'],
            'to' => ['required', 'date', 'after_or_equal:from'],
        ]);

        $rows = match ($validated['type']) {
            'booking' => Booking::with(['customer', 'schedule.route', 'vehicle'])
                ->whereBetween('created_at', [$validated['from'].' 00:00:00', $validated['to'].' 23:59:59'])
                ->get()->map(fn (Booking $b) => [
                    $b->booking_code, $b->service_type, $b->created_at->format('Y-m-d H:i'), $b->customer->name,
                    $b->schedule->route->name, $b->status, $b->total_amount,
                ]),
            'rental' => \App\Models\Rental::with('vehicle')
                ->whereBetween('created_at', [$validated['from'].' 00:00:00', $validated['to'].' 23:59:59'])
                ->get()->map(fn ($r) => [
                    $r->code, $r->created_at->format('Y-m-d H:i'), $r->name, $r->vehicle->name, $r->days, $r->status, $r->total,
                    $r->paid_at?->format('Y-m-d H:i'),
                ]),
            'payment' => Payment::with('booking')
                ->whereBetween('created_at', [$validated['from'].' 00:00:00', $validated['to'].' 23:59:59'])
                ->get()->map(fn (Payment $p) => [
                    $p->booking->booking_code, $p->amount, $p->method, $p->status, $p->confirmed_at?->format('Y-m-d H:i'),
                ]),
            'departure' => Trip::with(['schedule.route', 'vehicle'])
                ->whereBetween('created_at', [$validated['from'].' 00:00:00', $validated['to'].' 23:59:59'])
                ->get()->map(fn (Trip $t) => [
                    $t->schedule->route->name, $t->vehicle?->registration_number, $t->schedule->departure_at->format('Y-m-d H:i'),
                    $t->status, $t->actual_departure_at?->format('Y-m-d H:i'),
                ]),
            'refund' => Refund::with('booking')
                ->whereBetween('created_at', [$validated['from'].' 00:00:00', $validated['to'].' 23:59:59'])
                ->get()->map(fn (Refund $r) => [
                    $r->booking->booking_code, $r->amount, $r->reason, $r->status,
                    $r->processed_at?->format('Y-m-d H:i'), $r->failure_reason,
                ]),
        };

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $headers = match ($validated['type']) {
            'booking' => ['Kode Booking', 'Layanan', 'Waktu', 'Pelanggan', 'Rute', 'Status', 'Total'],
            'rental' => ['Kode Sewa', 'Waktu', 'Penyewa', 'Mobil', 'Hari', 'Status', 'Total', 'Dibayar'],
            'payment' => ['Kode Booking', 'Nominal', 'Metode', 'Status', 'Waktu Konfirmasi'],
            'departure' => ['Rute', 'Kendaraan', 'Keberangkatan', 'Status', 'Keberangkatan Aktual'],
            'refund' => ['Kode Booking', 'Nominal', 'Alasan', 'Status', 'Diproses', 'Kegagalan'],
        };
        $sheet->fromArray([$headers, ...$rows->all()]);
        $sheet->setAutoFilter($sheet->calculateWorksheetDimension());
        foreach (range('A', $sheet->getHighestColumn()) as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $filename = $validated['type'].'-'.$validated['from'].'-'.$validated['to'].'.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
