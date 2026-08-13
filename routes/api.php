<?php

use App\Http\Controllers\Api\ProdukController;

Route::get('/produk', [ProdukController::class, 'index']);