<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePurchaseItemsTable extends Migration
{
    public function up()
    {
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();

            // 購入履歴との関連付け
            $table->foreignId('purchase_id')
                ->constrained('purchases')
                ->onDelete('cascade');

            // 商品との関連付け
            $table->foreignId('product_id')
                ->constrained('products')
                ->onDelete('restrict');

            // 購入数量
            $table->unsignedInteger('quantity');

            // 購入時の単価
            $table->unsignedInteger('unit_price');

            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_items');
    }
}
