<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Days a barber is absent (sick, emergency, leave). Absent barbers are never assigned new bookings on those dates.
// A regular weekly day off is NOT stored here: it is simply a day missing from the barber's working days.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
            $table->date('absent_date');
            $table->string('reason', 120)->nullable();
            $table->timestamps();
            $table->unique(['staff_id', 'absent_date']);
            $table->index('absent_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_absences');
    }
};
