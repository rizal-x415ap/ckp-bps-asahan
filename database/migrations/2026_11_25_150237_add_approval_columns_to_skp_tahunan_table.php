<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('skp_tahunan', function (Blueprint $table) {
            if (!Schema::hasColumn('skp_tahunan', 'status')) {
                $table->string('status', 20)->default('draft')->after('target_biaya');
            }
            if (!Schema::hasColumn('skp_tahunan', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('skp_tahunan', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('skp_tahunan', 'catatan_approval')) {
                $table->text('catatan_approval')->nullable()->after('approved_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('skp_tahunan', function (Blueprint $table) {
            if (Schema::hasColumn('skp_tahunan', 'approved_by')) {
                $table->dropForeign(['approved_by']);
                $table->dropColumn('approved_by');
            }
            if (Schema::hasColumn('skp_tahunan', 'approved_at')) {
                $table->dropColumn('approved_at');
            }
            if (Schema::hasColumn('skp_tahunan', 'catatan_approval')) {
                $table->dropColumn('catatan_approval');
            }
            if (Schema::hasColumn('skp_tahunan', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
