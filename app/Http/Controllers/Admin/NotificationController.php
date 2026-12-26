<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendWhatsAppNotification;
use App\Models\Notification;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        return view('admin.notifications', [
            'notifications' => Notification::latest()->paginate(20),
        ]);
    }

    public function retry(Notification $notification): RedirectResponse
    {
        if ($notification->status === 'sent') {
            return back()->withErrors(['notification' => 'Pesan yang sudah terkirim tidak dapat dikirim ulang.']);
        }

        $notification->update([
            'status' => 'queued',
            'failure' => null,
        ]);
        SendWhatsAppNotification::dispatch($notification);

        return back()->with('status', 'Pengiriman notifikasi dijadwalkan ulang.');
    }
}
