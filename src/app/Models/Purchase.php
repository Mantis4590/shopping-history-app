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

    public function storeInfo()
    {
        return $this->belongsTo(Store::class, 'store_id');
    }
}
