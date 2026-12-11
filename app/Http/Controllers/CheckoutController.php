<?php

namespace App\Http\Controllers;

use App\Models\PaperType;
use App\Models\PickupSession;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function index(Request $request)
    {
        $quantity = max(1, min(50, $request->integer('qty', 1)));
        $selectedSession = $request->filled('session')
            ? PickupSession::active()->find($request->integer('session'))
            : null;
        $user = auth()->user();
        $package = $request->filled('paper_type_id')
            ? PaperType::query()->findOrFail($request->integer('paper_type_id'))
            : PaperType::query()->where('code', 'PKT-A01')->firstOrFail();

        return view('user.checkout.index', [
            'user' => $user,
            'profile' => $user?->profile,
            'package' => $package,
            'sessions' => PickupSession::active()->ordered()->get(),
            'quantity' => $quantity,
            'selectedSession' => $selectedSession,
        ]);
    }
}
