<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Purchase;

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

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::get('/purchases', function() {
    return response()->json(
        Purchase::orderBy('date', 'desc')
            ->orderBy('id', 'desc')
            ->get()
    );
});

Route::get('/purchases/{id}', function ($id) {
    $purchase = Purchase::find($id);

    if (!$purchase) {
        return response()->json([
            'message' => '購入履歴が見つかりません',
        ], 404);
    }

    return response()->json($purchase);
});


Route::post('/purchases', function (Request $request) {
    $validated = $request->validate([
        'date' => 'required|date',
        'store' => 'required|string|max:255',
        'amount' => 'required|integer|min:0',
    ]);

    $purchase = Purchase::create($validated);

    return response()->json($purchase, 201);
});

Route::put('/purchases/{id}', function (Request $request, $id) {
    $purchase = Purchase::find($id);

    if (!$purchase) {
        return response()->json([
            'message' => '購入履歴が見つかりません',
        ], 404);
    }

    $validated = $request->validate([
        'date' => 'required|date',
        'store' => 'required|string|max:255',
        'amount' => 'required|integer|min:0',
    ]);

    $purchase->update($validated);

    return response()->json($purchase);
});

Route::delete('/purchases/{id}', function ($id) {
    $purchase = Purchase::find($id);

    if (!$purchase) {
        return response()->json([
            'message' => '購入履歴が見つかりません'
        ], 404);
    }

    $purchase->delete();

    return response()->noContent();
});