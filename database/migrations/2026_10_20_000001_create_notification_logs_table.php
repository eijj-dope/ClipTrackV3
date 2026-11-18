<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Remembers every text and email the system tried to send, and what happened.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('appointment_id')->nullable()->constrained('appointments')->nullOnDelete();
            $table->string('channel', 10);            // sms or email
            $table->string('recipient', 120);
            $table->string('event', 30);              // received, confirmed, cancelled, rescheduled, reminder, test
            $table->text('message');
            $table->string('status', 12);             // sent, logged, failed, skipped
            $table->string('error', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_logs');
    }
};
