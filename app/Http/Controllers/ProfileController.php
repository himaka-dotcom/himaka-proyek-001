<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use Illuminate\Http\RedirectResponse;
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

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'phone' => ['nullable', 'string', 'max:30'],
            'class_name' => ['nullable', 'string', 'max:50'],
            'faculty' => ['nullable', 'string', 'max:255'],
        ]);

        $request->user()->profile()->updateOrCreate([], $data);

        return redirect()->route('profile')->with('status', 'Informasi profil berhasil diperbarui.');
    }
}
