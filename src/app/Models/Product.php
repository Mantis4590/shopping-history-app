<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'category_id',
    ];

    // カテゴリーとの関連付け
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    // 購入明細との関連付け
    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class, 'product_id');
    }
}
