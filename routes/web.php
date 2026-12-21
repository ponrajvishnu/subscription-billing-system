<?php

use App\Models\Merchant;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::middleware('auth')->get('/dashboard/{merchant}', function (Merchant $merchant) {
    abort_unless(auth()->user()->can('view', $merchant), 403);

    return view('merchant-dashboard', ['merchantId' => $merchant->id]);
})->name('merchant.dashboard');
