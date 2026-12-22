<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The shared medicine list. Pharmacies tick the ones they stock. */
class Medicine extends Model
{
    public const FORMS = ['tablet', 'capsule', 'syrup', 'injection', 'drops', 'cream', 'inhaler', 'sachet', 'other'];

    protected $fillable = [
        'name',
        'strength',
        'form',
        'generic_name',
        'brand',
        'category',
        'needs_cold_chain',
        'is_common',
        'added_by_pharmacy_id',
    ];

    protected $casts = [
        'needs_cold_chain' => 'boolean',
        'is_common' => 'boolean',
    ];

    public function stock()
    {
        return $this->hasMany(PharmacyMedicine::class);
    }
}
