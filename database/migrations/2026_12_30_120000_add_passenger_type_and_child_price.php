<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trip_ticket_prices', function (Blueprint $table) {
            $table->decimal('child_price', 10, 2)->nullable()->after('price');
        });

        Schema::table('seat_reservations', function (Blueprint $table) {
            $table->string('passenger_type', 10)->default('adult')->after('trip_type');
        });
    }

    public function down(): void
    {
        Schema::table('seat_reservations', function (Blueprint $table) {
            $table->dropColumn('passenger_type');
        });

        Schema::table('trip_ticket_prices', function (Blueprint $table) {
            $table->dropColumn('child_price');
        });
    }
};
