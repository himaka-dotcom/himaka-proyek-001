<?php

namespace App\Http\Controllers;

use App\Models\PaperType;

class KatalogProdukController extends Controller
{
    public function index()
    {
        return view('user.katalog-produk.index', [
            'packages' => PaperType::query()
                ->active()
                ->with('category')
                ->orderBy('name')
                ->get(),
        ]);
    }
}
