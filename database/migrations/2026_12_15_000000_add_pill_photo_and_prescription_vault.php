<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Pill photo and tag on a reminder (shown on the alarm), and the prescription
 * vault: a name and a valid-until date on saved prescriptions, plus a link
 * from a repeat order to the prescription it reused.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reminders', function (Blueprint $table) {
            $table->string('pill_photo')->nullable()->after('medicine_name');
            $table->string('pill_color', 20)->nullable()->after('pill_photo');
            $table->string('pill_shape', 20)->nullable()->after('pill_color');
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            $table->string('title', 120)->nullable()->after('notes');
            $table->date('valid_until')->nullable()->after('title');
            $table->unsignedBigInteger('reorder_of')->nullable()->after('valid_until');
        });
    }

    public function down(): void
    {
        Schema::table('reminders', function (Blueprint $table) {
            $table->dropColumn(['pill_photo', 'pill_color', 'pill_shape']);
        });
        Schema::table('prescriptions', function (Blueprint $table) {
            $table->dropColumn(['title', 'valid_until', 'reorder_of']);
        });
    }
};
