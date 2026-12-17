<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'payment_mode')) {
                    $table->string('payment_mode', 30)->default('in_house')->after('is_tax_exempt');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'payment_mode')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('payment_mode');
            });
        }
    }
};
