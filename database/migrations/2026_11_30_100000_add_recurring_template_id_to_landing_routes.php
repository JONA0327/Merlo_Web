<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// A dated trip opened by trips:activate-recurring remembers its recurring trip, so
// switching its bus no longer makes the next run open a second trip for that day.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('landing_routes', function (Blueprint $table) {
            $table->unsignedBigInteger('recurring_template_id')->nullable()->index();
        });

        // Trips still ahead that clearly came from a recurring one (same route and unit).
        $templates = DB::table('landing_routes')->whereNull('deleted_at')->whereNotNull('recurring_weekdays')->get();

        foreach ($templates as $template) {
            $weekdays = json_decode($template->recurring_weekdays, true) ?: [];

            DB::table('landing_routes')
                ->whereNull('deleted_at')
                ->where('from', $template->from)
                ->where('to', $template->to)
                ->where('bus_unit_id', $template->bus_unit_id)
                ->whereDate('day', '>=', now()->toDateString())
                ->get(['id', 'day'])
                ->filter(fn ($t) => in_array((int) date('w', strtotime($t->day)), $weekdays))
                ->each(fn ($t) => DB::table('landing_routes')->where('id', $t->id)->update(['recurring_template_id' => $template->id]));
        }
    }

    public function down(): void
    {
        Schema::table('landing_routes', function (Blueprint $table) {
            $table->dropIndex(['recurring_template_id']);
            $table->dropColumn('recurring_template_id');
        });
    }
};
