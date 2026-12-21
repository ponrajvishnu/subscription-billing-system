<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\MerchantController;
use App\Http\Controllers\Api\PlanController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\UsageController;
use App\Http\Controllers\Api\DashboardController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::get('/health', HealthController::class);
Route::post('/usage', [UsageController::class, 'store'])->middleware('throttle:usage');

Route::apiResource('merchants', MerchantController::class)->only(['store', 'show']);
Route::middleware('auth:sanctum')->get('merchants/{merchant}/dashboard', [DashboardController::class, 'show']);
Route::apiResource('merchants.plans', PlanController::class)
    ->parameters(['plans' => 'plan'])
    ->only(['index', 'store', 'show']);
Route::apiResource('merchants.customers', CustomerController::class)
    ->parameters(['customers' => 'customer'])
    ->only(['index', 'store']);

Route::post('merchants/{merchant}/customers/{customer}/subscriptions', [SubscriptionController::class, 'store']);
Route::get('merchants/{merchant}/customers/{customer}/subscriptions/{subscription}', [SubscriptionController::class, 'show']);
Route::patch('merchants/{merchant}/customers/{customer}/subscriptions/{subscription}/plan', [SubscriptionController::class, 'changePlan']);

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
