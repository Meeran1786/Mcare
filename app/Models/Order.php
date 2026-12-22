<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Fillable Fields
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'user_id',
        'pharmacy_id',
        'prescription_id',
        'address_id',
        'delivery_lat',
        'delivery_lng',
        'status',
        'payment_status',
        'payment_method',
        'total_amount',
        'quote_amount',
        'quote_note',
        'quote_status',
        'quoted_at',
        'quote_responded_at',
        'delivery_time',
        'delivery_date',
        'delivery_clock_time',
        'delivery_note',
        'completed_at',
        'substitutes',
        'needs_cold_chain',
        'delivery_otp',
        'delivery_photo',
        'delivery_proof',
        'delivery_proved_at',
    ];

    /** The delivery code is for the patient only; see OrderController::deliveryCode. */
    protected $hidden = ['delivery_otp', 'delivery_photo'];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    // Order belongs to User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Order belongs to Pharmacy
    public function pharmacy()
    {
        return $this->belongsTo(Pharmacy::class);
    }

    // Order belongs to Prescription (optional)
    public function prescription()
    {
        return $this->belongsTo(Prescription::class);
    }
    public function address()
    {
        return $this->belongsTo(Address::class);
    }
    /*
    |--------------------------------------------------------------------------
    | Attribute Casting
    |--------------------------------------------------------------------------
    */

    protected $casts = [
        'delivery_lat' => 'float',
        'delivery_lng' => 'float',
        'total_amount' => 'decimal:2',
        'delivery_time' => 'datetime',
        'delivery_date' => 'date',
        'completed_at' => 'datetime',
        'substitutes' => 'array',
        'needs_cold_chain' => 'boolean',
        'delivery_proved_at' => 'datetime',
    ];
}
