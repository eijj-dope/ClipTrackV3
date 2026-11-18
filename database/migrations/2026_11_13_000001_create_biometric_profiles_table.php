<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// One row per staff/admin who registered their face and ID.
// Nothing here is readable without the app's APP_KEY: every column is encrypted by the model.
// Only "face prints" (lists of 128 numbers) are kept. No selfie photos are stored.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('biometric_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->text('face_descriptors');   // encrypted: up to 5 face prints taken at registration
            $table->text('id_descriptor');      // encrypted: face print of the photo on the ID
            $table->string('id_type', 20);      // philsys, drivers, passport, ...
            $table->text('id_number');          // encrypted
            $table->longText('id_image');       // encrypted: the ID photo that was uploaded
            $table->timestamp('enrolled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_profiles');
    }
};
