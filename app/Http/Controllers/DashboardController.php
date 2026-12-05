<?php

namespace App\Http\Controllers;

use App\Services\DashboardSummary;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, DashboardSummary $summary): View
    {
        return view('admin.dashboard.index', [
            'user' => $request->user()->loadMissing('profile'),
            'counts' => $summary->counts(),
            'cash' => $summary->cash(),
            'lowStock' => $summary->lowStock(),
            'orders' => $summary->latestOrders(),
            'orderTotal' => $summary->total(),
        ]);
    }
}
