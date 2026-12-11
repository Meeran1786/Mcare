<?php

use App\Models\Pharmacy;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Public pharmacy pages on the website (/pharmacies/{city}/{slug}).
 * A pharmacy is shown only after it opts in (show_on_website), and only while
 * it is verified.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->string('slug', 120)->nullable()->unique()->after('pharmacy_name');
            $table->boolean('show_on_website')->default(false)->after('is_delivery_available');
            $table->unsignedSmallInteger('delivery_radius_km')->nullable()->after('show_on_website');
            $table->json('service_pincodes')->nullable()->after('delivery_radius_km');
        });

        Pharmacy::query()->whereNull('slug')->orderBy('id')->each(function (Pharmacy $pharmacy) {
            $pharmacy->slug = Pharmacy::makeSlug($pharmacy);
            $pharmacy->saveQuietly();
        });
    }

    public function down(): void
    {
        Schema::table('pharmacies', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['slug', 'show_on_website', 'delivery_radius_km', 'service_pincodes']);
        });
    }
};
