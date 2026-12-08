<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class RiwayatPesananController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan login untuk melihat riwayat pesanan.');
        }

        $orders = $user->orders()
            ->with(['items.paperType', 'pickupSession'])
            ->latest()
            ->get();

        return view('user.riwayat-pesanan.index', [
            'orders' => $orders,
            'order' => $orders->first(),
        ]);
    }
}
