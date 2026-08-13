<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Produk; // Import Model

class ProdukController extends Controller
{
    public function index()
    {
        return response()->json(Produk::all());
    }
}