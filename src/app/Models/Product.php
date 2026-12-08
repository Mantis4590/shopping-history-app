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

    // 商品が所属するカテゴリーを取得
    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id');
    }
}
