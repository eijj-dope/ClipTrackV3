<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The new face system (Human library) makes a face print of about 1,000 numbers instead of 128.
// Five of them, encrypted, no longer fit in a plain "text" column (64 KB), so the columns are made bigger.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biometric_profiles', function (Blueprint $table) {
            $table->longText('face_descriptors')->change();
            $table->longText('id_descriptor')->change();
        });
    }

    public function down(): void
    {
        Schema::table('biometric_profiles', function (Blueprint $table) {
            $table->text('face_descriptors')->change();
            $table->text('id_descriptor')->change();
        });
    }
};
