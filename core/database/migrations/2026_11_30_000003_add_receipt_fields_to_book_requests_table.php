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
        if (Schema::hasTable('book_requests')) {
            Schema::table('book_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('book_requests', 'received_at')) {
                    $table->timestamp('received_at')->nullable()->after('status');
                }
                if (!Schema::hasColumn('book_requests', 'received_note')) {
                    $table->string('received_note', 500)->nullable()->after('received_at');
                }
            });
        }

        if (Schema::hasTable('product_distributions')) {
            Schema::table('product_distributions', function (Blueprint $table) {
                if (!Schema::hasColumn('product_distributions', 'received_at')) {
                    $table->timestamp('received_at')->nullable()->after('status');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('book_requests')) {
            Schema::table('book_requests', function (Blueprint $table) {
                if (Schema::hasColumn('book_requests', 'received_note')) {
                    $table->dropColumn('received_note');
                }
                if (Schema::hasColumn('book_requests', 'received_at')) {
                    $table->dropColumn('received_at');
                }
            });
        }

        if (Schema::hasTable('product_distributions')) {
            Schema::table('product_distributions', function (Blueprint $table) {
                if (Schema::hasColumn('product_distributions', 'received_at')) {
                    $table->dropColumn('received_at');
                }
            });
        }
    }
};
