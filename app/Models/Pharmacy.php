<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Support\PrivateFiles;
use Illuminate\Database\Eloquent\Model;

class Pharmacy extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'owner_name',
        'pharmacy_name',
        'pharmacy_photo',

        'license_number',
        'license_file',

        'gst_number',
        'gst_file',

        'registration_number',

        'address_line',
        'area',
        'landmark',
        'city',
        'state',
        'pincode',

        'latitude',
        'longitude',

        'opening_time',
        'closing_time',

        'verification_status',
        'rejection_reason',

        'is_verified',
        'is_delivery_available',

        'show_on_website',
        'delivery_radius_km',
        'service_pincodes',
    ];

    protected $casts = [
        'is_verified' => 'boolean',
        'is_delivery_available' => 'boolean',
        'show_on_website' => 'boolean',
        'service_pincodes' => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (Pharmacy $pharmacy) {
            if (empty($pharmacy->slug)) {
                $pharmacy->slug = static::makeSlug($pharmacy);
            }
        });
    }

    /** URL name for the website page: shop name + area, made unique. */
    public static function makeSlug(Pharmacy $pharmacy): string
    {
        $base = \Illuminate\Support\Str::slug(trim($pharmacy->pharmacy_name.' '.$pharmacy->area)) ?: 'pharmacy';
        $base = substr($base, 0, 100);
        $slug = $base;
        for ($n = 2; static::where('slug', $slug)->when($pharmacy->exists, fn ($q) => $q->whereKeyNot($pharmacy->getKey()))->exists(); $n++) {
            $slug = $base.'-'.$n;
        }

        return $slug;
    }

    /** Verified pharmacies that may appear on public pages (without naming them). */
    public function scopeServing($query)
    {
        return $query->where('is_verified', true)->where('is_delivery_available', true);
    }

    /** Pharmacies that opted in to their own public page. */
    public function scopeListedOnWebsite($query)
    {
        return $query->where('is_verified', true)->where('show_on_website', true);
    }

    /** Licence and GST documents are private: signed, expiring link or null. */
    public function documentUrl(string $attribute): ?string
    {
        return PrivateFiles::url($this->{$attribute} ?? null);
    }

    public function toArray()
    {
        $data = parent::toArray();

        // Signed paths, so apps that build "<site>/storage/<file>" still work.
        foreach (['license_file', 'gst_file'] as $document) {
            if (array_key_exists($document, $data)) {
                $data[$document] = PrivateFiles::storagePath($this->{$document});
            }
        }

        return $data;
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** Extra shop photos and document pages. */
    public function files()
    {
        return $this->hasMany(PharmacyFile::class)->orderBy('id');
    }

    /** Signed or public links for one kind of file: photo, license or gst. */
    public function fileUrls(string $kind): array
    {
        return $this->files->where('kind', $kind)->map(fn ($f) => $f->url())->filter()->values()->all();
    }

    /** Cover photo first, then the extra shop photos. */
    public function photoUrls(): array
    {
        $cover = $this->pharmacy_photo ? [\Illuminate\Support\Facades\Storage::disk('public')->url($this->pharmacy_photo)] : [];

        return array_merge($cover, $this->fileUrls('photo'));
    }

    /**
     * Every page of a document. Pharmacies that uploaded before multi-page
     * support have only the single file in the old column.
     */
    public function documentPageUrls(string $kind): array
    {
        $pages = $this->fileUrls($kind);
        if ($pages) {
            return $pages;
        }
        $single = $this->documentUrl($kind.'_file');

        return $single ? [$single] : [];
    }

    public function orders()
    {
        return $this->hasMany(
            \App\Models\Order::class,
            'pharmacy_id'
        );
    }
}