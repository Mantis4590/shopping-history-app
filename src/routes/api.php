<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Purchase;
use App\Models\Store;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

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

Route::get('/purchases', function () {
    $purchases = Purchase::with(['storeInfo', 'items.product'])
        ->orderBy('date', 'desc')
        ->orderBy('id', 'desc')
        ->get();

    return response()->json($purchases);
});

Route::get('/purchases/{id}', function ($id) {
    $purchase = Purchase::with(['storeInfo', 'items.product'])
        ->find($id);

    if (!$purchase) {
        return response()->json([
            'message' => '購入履歴が見つかりません',
        ], 404);
    }

    return response()->json($purchase);
});

// 購入履歴の新規登録
Route::post('/purchases', function (Request $request) {
    $validated = $request->validate([
        'date' => 'required|date',
        'store_id' => 'required|integer|exists:stores,id',
        'items' => 'required|array|min:1',
        'items.*.product_id' => 'required|integer|exists:products,id',
        'items.*.quantity' => 'required|integer|min:1|max:4294967295',
        'items.*.unit_price' => 'required|integer|min:0|max:4294967295',
    ]);

    // 合計金額を計算
    $amount = 0;

    foreach ($validated['items'] as $item) {
        $subtotal = $item['quantity'] * $item['unit_price'];

        if ($subtotal > 4294967295 - $amount) {
            return response()->json([
                'message' => '合計金額が上限を超えています。',
                'errors' => [
                    'items' => ['合計金額が上限を超えています。'],
                ],
            ], 422);
        }

        $amount += $subtotal;
    }

    // 購入履歴と購入明細をまとめて登録
    $purchase = DB::transaction(function () use ($validated, $amount) {
        $purchase = Purchase::create([
            'date' => $validated['date'],
            'store_id' => $validated['store_id'],
            'amount' => $amount,
        ]);

        $purchase->items()->createMany($validated['items']);

        return $purchase;
    });

    return response()->json(
        $purchase->load(['storeInfo', 'items.product']),
        201
    );
});

// 購入履歴の更新
Route::put('/purchases/{id}', function (Request $request, $id) {
    $purchase = Purchase::find($id);

    if (!$purchase) {
        return response()->json([
            'message' => '購入履歴が見つかりません',
        ], 404);
    }

    $validated = $request->validate([
        'date' => 'required|date',
        'store_id' => 'required|integer|exists:stores,id',
        'items' => 'required|array|min:1',
        'items.*.product_id' => 'required|integer|exists:products,id',
        'items.*.quantity' => 'required|integer|min:1|max:4294967295',
        'items.*.unit_price' => 'required|integer|min:0|max:4294967295',
    ]);

    // 合計金額を再計算
    $amount = 0;

    foreach ($validated['items'] as $item) {
        $subtotal = $item['quantity'] * $item['unit_price'];

        if ($subtotal > 4294967295 - $amount) {
            return response()->json([
                'message' => '合計金額が上限を超えています。',
                'errors' => [
                    'items' => ['合計金額が上限を超えています。'],
                ],
            ], 422);
        }

        $amount += $subtotal;
    }

    // 購入履歴と購入明細をまとめて更新
    DB::transaction(function () use ($purchase, $validated, $amount) {
        $purchase->update([
            'date' => $validated['date'],
            'store_id' => $validated['store_id'],
            'amount' => $amount,
        ]);

        // 既存の購入明細を削除
        $purchase->items()->delete();

        // 編集後の購入明細を登録
        $purchase->items()->createMany($validated['items']);
    });

    return response()->json(
        $purchase->load(['storeInfo', 'items.product'])
    );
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

// 店舗一覧の取得
Route::get('/stores', function () {
    return response()->json(
        Store::orderBy('name')->get()
    );
});

// 店舗の新規登録
Route::post('/stores', function (Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
    ]);

    $store = Store::create($validated);

    return response()->json($store, 201);
});

// 店舗詳細の取得
Route::get('/stores/{id}', function ($id) {
    $store = Store::find($id);

    if (!$store) {
        return response()->json([
            'message' => '店舗情報が見つかりません'
        ], 404);
    }

    return response()->json($store);
});

// 店舗情報の更新
Route::put('/stores/{id}', function (Request $request, $id) {
    $store = Store::find($id);

    if (!$store) {
        return response()->json([
            'message' => '店舗情報が見つかりません'
        ], 404);
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255',
    ]);

    $store->update($validated);

    return response()->json($store);
});

// 店舗情報の削除
Route::delete('/stores/{id}', function ($id) {
    $store = Store::find($id);

    if (!$store) {
        return response()->json([
            'message' => '店舗情報が見つかりません'
        ], 404);
    }

    if ($store->purchases()->exists()) {
        return response()->json([
            'message' => '購入履歴で使用されている店舗は削除できません'
        ], 409);
    }

    try {
        $store->delete();
    } catch (\Illuminate\Database\QueryException $e) {
        if (($e->errorInfo[1] ?? null) == 1451) {
            return response()->json([
                'message' => '購入履歴で使用されている店舗は削除できません'
            ], 409);
        }

        throw $e;
    }

    return response()->noContent();
});

// カテゴリー一覧の取得
Route::get('/categories', function () {
    return response()->json(
        Category::orderBy('name')
            ->orderBy('id')
            ->get()
    );
});

// カテゴリー詳細の取得
Route::get('/categories/{id}', function ($id) {
    $category = Category::find($id);

    if (!$category) {
        return response()->json([
            'message' => 'カテゴリーが見つかりません'
        ], 404);
    }

    return response()->json($category);
});

// カテゴリーの新規登録
Route::post('/categories', function (Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
    ]);

    $category = Category::create($validated);

    return response()->json($category, 201);
});

// カテゴリーの更新
Route::put('/categories/{id}', function (Request $request, $id) {
    $category = Category::find($id);

    if (!$category) {
        return response()->json([
            'message' => 'カテゴリーが見つかりません'
        ], 404);
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255',
    ]);

    $category->update($validated);

    return response()->json($category);
});

// カテゴリーの削除
Route::delete('/categories/{id}', function ($id) {
    $category = Category::find($id);

    // カテゴリーが存在しない場合
    if (!$category) {
        return response()->json([
            'message' => 'カテゴリーが見つかりません',
        ], 404);
    }

    // 商品で使用されている場合
    if ($category->products()->exists()) {
        return response()->json([
            'message' => '商品で使用されているカテゴリーは削除できません。',
        ], 409);
    }

    // カテゴリーの削除
    try {
        $category->delete();
    } catch (\Illuminate\Database\QueryException $e) {
        // 外部キー制約による削除エラー
        if (($e->errorInfo[1] ?? null) == 1451) {
            return response()->json([
                'message' => '商品で使用されているカテゴリーは削除できません。',
            ], 409);
        }

        throw $e;
    }

    return response()->noContent();
});

// 商品一覧の取得
Route::get('/products', function () {
    $products = Product::with('category')
        ->orderBy('name')
        ->orderBy('id')
        ->get();

    return response()->json($products);
});

// 商品詳細の取得
Route::get('/products/{id}', function ($id) {
    $product = Product::with('category')->find($id);

    if (!$product) {
        return response()->json([
            'message' => '商品が見つかりません',
        ], 404);
    }

    return response()->json($product);
});

Route::get('/products/{id}/purchases', function ($id) {
    $product = Product::with('category')->find($id);

    if (!$product) {
        return response()->json([
            'message' => '商品が見つかりません。',
        ], 404);
    }

    $purchaseItems = $product->purchaseItems()
        ->with('purchase.storeInfo')
        ->join(
            'purchases',
            'purchase_items.purchase_id',
            '=',
            'purchases.id'
        )
        ->select('purchase_items.*')
        ->orderByDesc('purchases.date')
        ->orderByDesc('purchases.id')
        ->orderByDesc('purchase_items.id')
        ->get();

    return response()->json([
        'product' => $product,
        'purchase_items' => $purchaseItems,
    ]);
});


// 商品の新規登録
Route::post('/products', function (Request $request) {
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'category_id' => 'required|integer|exists:categories,id',
    ]);

    $product = Product::create($validated);

    return response()->json(
        $product->load('category'),
        201
    );
});

// 商品情報の更新
Route::put('/products/{id}', function (Request $request, $id) {
    $product = Product::find($id);

    if (!$product) {
        return response()->json([
            'message' => '商品が見つかりません',
        ], 404);
    }

    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'category_id' => 'required|integer|exists:categories,id',
    ]);

    $product->update($validated);

    return response()->json(
        $product->load('category')
    );
});

// 商品の削除
Route::delete('/products/{id}', function ($id) {
    $product = Product::find($id);

    if (!$product) {
        return response()->json([
            'message' => '商品が見つかりません',
        ], 404);
    }

    // 購入履歴で使用されている場合は削除しない
    if ($product->purchaseItems()->exists()) {
        return response()->json([
            'message' => '購入履歴で使用されている商品は削除できません。',
        ], 409);
    }

    try {
        $product->delete();
    } catch (\Illuminate\Database\QueryException $e) {
        if (($e->errorInfo[1] ?? null) == 1451) {
            return response()->json([
                'message' => '購入履歴で使用されている商品は削除できません。',
            ], 409);
        }

        throw $e;
    }

    return response()->noContent();
});
