<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One medicine a pharmacy has in stock, with an optional price and expiry date. */
class PharmacyMedicine extends Model
{
    protected $fillable = [
        'pharmacy_id',
        'medicine_id',
        'price',
        'stock_quantity',
        'is_available',
        'expiry_date',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'is_available' => 'boolean',
        'expiry_date' => 'date:Y-m-d',
    ];

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }
}
