<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->string('type', 20)->default('refund')->after('event_id'); // refund | dispute
            $table->string('refund_key')->nullable()->after('gateway_refund_id');
            $table->text('admin_note')->nullable();
            $table->jsonb('gateway_response')->nullable();
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->timestamp('processed_at')->nullable();

            $table->unique('order_id');   // 1 order = 1 antrean
            $table->foreign('processed_by')->references('id')->on('users')->nullOnDelete();
        });

        // backfill data lama
        DB::statement("UPDATE refunds SET type = 'dispute' WHERE status = 'disputed' OR reason ILIKE '[SENGKETA]%'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropForeign(['processed_by']);
            $table->dropUnique(['order_id']);
            $table->dropColumn(['type', 'refund_key', 'admin_note', 'gateway_response', 'processed_by', 'processed_at']);
        });
    }
};
