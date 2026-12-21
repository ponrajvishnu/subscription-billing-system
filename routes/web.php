<?php

use App\Models\Merchant;
use App\Models\User;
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

if (app()->environment('local')) {
    Route::get('/_preview/dashboard/{merchant}', function (Merchant $merchant) {
        abort_unless($merchant->user_id, 404);

        auth()->login(User::findOrFail($merchant->user_id));

        return redirect()->route('merchant.dashboard', $merchant);
    })->name('local.dashboard.preview');
}
