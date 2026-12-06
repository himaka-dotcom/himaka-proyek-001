<?php

namespace App\Http\Controllers;

use App\Models\PaperType;
use App\Models\PickupSession;

class DetailProdukController extends Controller
{
    public function index()
    {
        return view('user.detail-produk.index', [
            'package' => PaperType::active()->where('code', 'PKT-A01')->firstOrFail(),
            'sessions' => PickupSession::active()->ordered()->get(),
        ]);
    }
}
