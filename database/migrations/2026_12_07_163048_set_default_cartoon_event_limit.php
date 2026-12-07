<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Events saved with "no limit" get the new default event cap, so no event
     * runs without a ceiling on paid cartoons.
     */
    public function up(): void
    {
        DB::table('events')->whereNotNull('cartoon_config')->orderBy('id')->each(function (object $event): void {
            $config = json_decode($event->cartoon_config, true);

            if (! is_array($config) || filled($config['event_limit'] ?? null)) {
                return;
            }

            $config['event_limit'] = 300;

            DB::table('events')->where('id', $event->id)->update(['cartoon_config' => json_encode($config)]);
        });
    }

    public function down(): void
    {
        //
    }
};
