<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quote_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('quote_requests', 'lead_status')) {
                $table->string('lead_status', 60)->default('New Inquiry')->index()->after('status');
            }
            if (!Schema::hasColumn('quote_requests', 'lead_entry_date')) {
                $table->date('lead_entry_date')->nullable()->after('lead_status');
            }
        });

        DB::table('quote_requests')
            ->whereNull('lead_status')
            ->orWhere('lead_status', '')
            ->update(['lead_status' => 'New Inquiry']);

        if (!Schema::hasTable('quote_request_comments')) {
            Schema::create('quote_request_comments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quote_request_id')->constrained('quote_requests')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('body');
                $table->timestamps();

                $table->index(['quote_request_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_request_comments');

        Schema::table('quote_requests', function (Blueprint $table) {
            if (Schema::hasColumn('quote_requests', 'lead_entry_date')) {
                $table->dropColumn('lead_entry_date');
            }
            if (Schema::hasColumn('quote_requests', 'lead_status')) {
                $table->dropColumn('lead_status');
            }
        });
    }
};
