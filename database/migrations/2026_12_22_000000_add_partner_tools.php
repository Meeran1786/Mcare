<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Partner app upgrades: medicine listing (shared list + what each pharmacy
 * stocks), substitutes and cold-chain on the price, and delivery proof.
 * Everything is new and nullable, so older apps keep working.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->string('strength', 60)->nullable()->after('name');
            $table->string('form', 40)->nullable()->after('strength');
            $table->boolean('needs_cold_chain')->default(false);
            $table->boolean('is_common')->default(false);
            $table->unsignedBigInteger('added_by_pharmacy_id')->nullable();
        });

        Schema::table('pharmacy_medicines', function (Blueprint $table) {
            $table->decimal('price', 8, 2)->nullable()->change();
            $table->date('expiry_date')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->json('substitutes')->nullable();
            $table->boolean('needs_cold_chain')->default(false);
            $table->string('delivery_otp', 6)->nullable();
            $table->string('delivery_photo')->nullable();
            $table->string('delivery_proof', 10)->nullable();
            $table->timestamp('delivery_proved_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['substitutes', 'needs_cold_chain', 'delivery_otp', 'delivery_photo', 'delivery_proof', 'delivery_proved_at']);
        });
        Schema::table('pharmacy_medicines', function (Blueprint $table) {
            $table->dropColumn('expiry_date');
        });
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn(['strength', 'form', 'needs_cold_chain', 'is_common', 'added_by_pharmacy_id']);
        });
    }
};
