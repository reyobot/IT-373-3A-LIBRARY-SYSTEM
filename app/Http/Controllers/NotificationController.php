<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function open(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()->notifications()->findOrFail($notification);
        $item->markAsRead();

        if ($request->user()->isLibrarian()) {
            $reservationId = (int) ($item->data['reservation_id'] ?? 0);

            return redirect()->to(route('librarian.dashboard').($reservationId ? "#reservation-{$reservationId}" : ''));
        }

        if ($request->user()->role === 'member') {
            return redirect()->route('reservations.index');
        }

        return redirect()->route('admin.dashboard');
    }
}
