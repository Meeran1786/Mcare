<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When the person deleted their account (in the app or on /delete-account). */
return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'account_deleted_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->timestamp('account_deleted_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'account_deleted_at')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('account_deleted_at');
            });
        }
    }
};
