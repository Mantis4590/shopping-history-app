<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'date',
        'store_id',
        'amount',
    ];

    // 店舗との関連付け
    public function storeInfo()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }

    // 購入明細との関連付け
    public function items()
    {
        return $this->hasMany(PurchaseItem::class, 'purchase_id');
    }
}
