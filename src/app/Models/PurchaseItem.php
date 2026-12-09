<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_id',
        'product_id',
        'quantity',
        'unit_price',
    ];

    // 購入履歴との関連付け
    public function purchase()
    {
        return $this->belongsTo(Purchase::class, 'purchase_id');
    }

    // 商品との関連付け
    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }
}
