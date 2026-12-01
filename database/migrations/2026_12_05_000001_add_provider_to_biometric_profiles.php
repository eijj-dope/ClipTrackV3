<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// The face and ID check now runs on ID Analyzer. It does not need our own face prints any more, so those two columns
// may be empty. "provider" tells the two systems apart: rows made before this change are 'legacy' and are no longer
// used at login (those people log in with the password only until they register again on the Face and ID page).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('biometric_profiles', function (Blueprint $table) {
            $table->string('provider', 20)->default('legacy')->after('user_id');
            $table->longText('face_descriptors')->nullable()->change();
            $table->longText('id_descriptor')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('biometric_profiles', function (Blueprint $table) {
            $table->dropColumn('provider');
        });
    }
};
