<?php

namespace App\Http\Controllers;

use App\Models\PaperType;
use App\Models\PickupSession;

class DetailProdukController extends Controller
{
    public function index(?int $id = null)
    {
        $packageQuery = PaperType::active();

        if ($id !== null) {
            $packageQuery->whereKey($id);
        } else {
            $packageQuery->where('code', 'PKT-A01');
        }

        return view('user.detail-produk.index', [
            'package' => $packageQuery->firstOrFail(),
            'sessions' => PickupSession::active()->ordered()->get(),
        ]);
    }
}
