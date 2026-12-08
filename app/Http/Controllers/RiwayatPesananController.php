<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class RiwayatPesananController extends Controller
{
    /**
     * Riwayat pesanan milik user login (baca-saja, tanpa aksi mutasi).
     *
     * Filter utama: order dengan user_id = user login.
     * Fallback NIM: order guest (user_id null) yang NIM-nya sama dengan
     * profil user login — mis. dibuat sebelum daftar atau pesanan manual
     * petugas dengan NIM tersebut.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan login untuk melihat riwayat pesanan.');
        }

        $studentId = $user->profile?->student_id;

        $orders = Order::query()
            ->where(function ($query) use ($user, $studentId) {
                $query->where('user_id', $user->id);

                if ($studentId) {
                    $query->orWhere(function ($query) use ($studentId) {
                        $query->whereNull('user_id')
                            ->where('student_id', $studentId);
                    });
                }
            })
            ->with(['items.paperType', 'pickupSession'])
            ->latest()
            ->get();

        return view('user.riwayat-pesanan.index', [
            'orders' => $orders,
            'order' => $orders->first(),
            'studentId' => $studentId,
        ]);
    }
}