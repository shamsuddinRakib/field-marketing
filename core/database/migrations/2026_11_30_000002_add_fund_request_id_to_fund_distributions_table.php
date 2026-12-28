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
        if (Schema::hasTable('fund_distributions') && !Schema::hasColumn('fund_distributions', 'fund_request_id')) {
            Schema::table('fund_distributions', function (Blueprint $table) {
                $table->unsignedBigInteger('fund_request_id')->nullable()->after('user_id');
                $table->index('fund_request_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('fund_distributions') && Schema::hasColumn('fund_distributions', 'fund_request_id')) {
            Schema::table('fund_distributions', function (Blueprint $table) {
                $table->dropIndex(['fund_request_id']);
                $table->dropColumn('fund_request_id');
            });
        }
    }
};
