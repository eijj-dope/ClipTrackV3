<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// The price a visit was sold at, saved when the visit is marked completed.
// Without this, changing a service's price later would change the sales of past months.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('source');
        });
        // Visits that were already completed get the service's current price.
        DB::statement("UPDATE appointments SET price = (SELECT price FROM services WHERE services.id = appointments.service_id) WHERE status = 'completed' AND price IS NULL");
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
