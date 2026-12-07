<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class FinalizeStoreRelationOnPurchasesTable extends Migration
{
    public function up()
    {
        // 店舗IDが未設定の購入履歴がないか確認
        if (DB::table('purchases')->whereNull('store_id')->exists()) {
            throw new \RuntimeException(
                '店舗IDが未設定の購入履歴が存在します。'
            );
        }

        // 店舗IDを必須に変更し、旧店舗名カラムを削除
        DB::statement(
            'ALTER TABLE purchases
             MODIFY COLUMN store_id BIGINT UNSIGNED NOT NULL,
             DROP COLUMN store'
        );
    }

    public function down()
    {
        // 旧店舗名カラムを復元
        Schema::table('purchases', function (Blueprint $table) {
            $table->string('store')->nullable()->after('date');
        });

        // 関連する店舗の名前を復元
        DB::statement(
            'UPDATE purchases
             INNER JOIN stores ON purchases.store_id = stores.id
             SET purchases.store = stores.name'
        );

        // 元のカラム設定に戻す
        DB::statement(
            'ALTER TABLE purchases
             MODIFY COLUMN store VARCHAR(255) NOT NULL,
             MODIFY COLUMN store_id BIGINT UNSIGNED NULL'
        );
    }
}
