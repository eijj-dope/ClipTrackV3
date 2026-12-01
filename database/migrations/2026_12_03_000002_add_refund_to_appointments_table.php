<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// When the shop cancels a booking that already has a paid downpayment, the downpayment is refunded by GCash.
// "Refund due" = cancelled + deposit_paid_at is set + deposit_refunded_at is still empty.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->timestamp('deposit_refunded_at')->nullable();
            $table->string('deposit_refund_ref', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['deposit_refunded_at', 'deposit_refund_ref']);
        });
    }
};
