<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->loadMissing('profile');

        return view('user.profile.index', [
            'user' => $user,
            'profile' => $user->profile,
            'totalOrders' => $user->orders()->where('status', '!=', OrderStatus::Cancelled)->count(),
            'pickedUpOrders' => $user->orders()->where('status', OrderStatus::PickedUp)->count(),
        ]);
    }
}
