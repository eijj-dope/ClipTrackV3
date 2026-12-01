<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Dates the whole shop is closed (holidays, emergencies). No booking can be made on these dates.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shop_closures', function (Blueprint $table) {
            $table->id();
            $table->date('closed_date')->unique();
            $table->string('reason', 60)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shop_closures');
    }
};
