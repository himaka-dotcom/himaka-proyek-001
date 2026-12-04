<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchOrderRequest;
use App\Services\OrderAdmin;
use Illuminate\View\View;

class PesananController extends Controller
{
    public function index(SearchOrderRequest $request, OrderAdmin $admin): View
    {
        return view('admin.pesanan.index', [
            'orders' => $admin->search(
                $request->validated(),
                (int) $request->input('per_page', 10)
            ),
            'counts' => $admin->countByStatus(),
            'filters' => $request->validated(),
        ]);
    }
}
