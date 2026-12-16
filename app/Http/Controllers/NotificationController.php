<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Dropdown notifikasi header: buka (tandai dibaca + redirect ke URL notifikasi) & tandai semua dibaca. */
class NotificationController extends Controller
{
    public function show(Request $request, string $notification)
    {
        $notification = $request->user()->notifications()->findOrFail($notification);
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('dashboard'));
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }
}
