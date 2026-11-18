<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The old feedback table only had a rating. These columns turn it into reviews that can be shown on the website.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feedback', function (Blueprint $table) {
            $table->text('comment')->nullable();
            $table->string('display_name', 60)->nullable();   // the name the client chose to show, e.g. "Juan D."
            $table->boolean('is_public')->default(true);       // the client agreed to show it on the website
            $table->timestamp('hidden_at')->nullable();        // set when the admin removes it from the website
            $table->unsignedBigInteger('service_id')->nullable();
            $table->unsignedBigInteger('staff_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('feedback', function (Blueprint $table) {
            $table->dropColumn(['comment', 'display_name', 'is_public', 'hidden_at', 'service_id', 'staff_id']);
        });
    }
};
