<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Online bookings need a GCash downpayment before staff can confirm them.
//   deposit_amount   how much was asked at booking time (NULL = no downpayment needed, e.g. walk-ins and old bookings)
//   deposit_paid_at  when staff marked the downpayment as received (NULL = not paid yet)
//   deposit_ref      the GCash reference number staff checked
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->decimal('deposit_amount', 10, 2)->nullable();
            $table->timestamp('deposit_paid_at')->nullable();
            $table->string('deposit_ref', 30)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn(['deposit_amount', 'deposit_paid_at', 'deposit_ref']);
        });
    }
};
