<?php

namespace App\Http\Controllers;

use App\Models\PaperType;
use App\Models\PickupSession;

class CheckoutController extends Controller
{
    public function index()
    {
        $user = auth()->user();

        return view('user.checkout.index', [
            'user' => $user,
            'profile' => $user?->profile,
            'package' => PaperType::active()->where('code', 'PKT-A01')->firstOrFail(),
            'sessions' => PickupSession::active()->ordered()->get(),
        ]);
    }
}
