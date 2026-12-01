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
        if (!Schema::hasTable('sale_amount_deposits')) {
            Schema::create('sale_amount_deposits', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->decimal('amount', 12, 2)->default(0);
                $table->date('deposit_date')->nullable();
                $table->string('payment_method', 50)->default('cash');
                $table->string('txn_id', 100)->nullable();
                $table->string('note', 255)->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('approved');
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();

                $table->index('user_id');
                $table->index('status');
                $table->index('deposit_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sale_amount_deposits');
    }
};
