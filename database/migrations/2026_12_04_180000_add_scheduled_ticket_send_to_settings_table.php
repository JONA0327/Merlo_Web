<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->boolean('scheduled_send_enabled')->default(false);
            $table->string('scheduled_send_time', 5)->default('18:00');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn(['scheduled_send_enabled', 'scheduled_send_time']);
        });
    }
};
