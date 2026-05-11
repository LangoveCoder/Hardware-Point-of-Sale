<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('offline_sync_jobs', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->after('direction');
            $table->string('client_reference', 100)->nullable()->after('status');
            $table->unsignedBigInteger('resolved_sale_id')->nullable()->after('client_reference');
            $table->json('conflict_data')->nullable()->after('resolved_sale_id');
            $table->timestamp('resolved_at')->nullable()->after('conflict_data');
            $table->unsignedBigInteger('resolved_by')->nullable()->after('resolved_at');
            $table->string('resolution_action', 20)->nullable()->after('resolved_by');
            $table->unsignedSmallInteger('retry_count')->default(0)->after('resolution_action');

            $table->index('status');
            $table->index('client_reference');
        });
    }

    public function down(): void
    {
        Schema::table('offline_sync_jobs', function (Blueprint $table) {
            $table->dropIndex('offline_sync_jobs_status_index');
            $table->dropIndex('offline_sync_jobs_client_reference_index');
        });

        Schema::table('offline_sync_jobs', function (Blueprint $table) {
            $table->dropColumn([
                'status', 'client_reference', 'resolved_sale_id', 'conflict_data',
                'resolved_at', 'resolved_by', 'resolution_action', 'retry_count',
            ]);
        });
    }
};
