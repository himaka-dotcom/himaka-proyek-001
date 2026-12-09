<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class KatalogProdukController extends Controller
{
    public function index(){
        return view('user.katalog-produk.index');
    }
}
