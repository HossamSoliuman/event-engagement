<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * @var array<string, array{0: string, 1: string}>
     */
    private array $texts = [
        'consent_text_en' => [
            'I agree that my photo is sent to OpenAI to create my cartoon.',
            'I agree that my photo is sent to an AI service to create my cartoon.',
        ],
        'consent_text_de' => [
            'Ich bin einverstanden, dass mein Foto zur Erstellung meines Cartoons an OpenAI gesendet wird.',
            'Ich bin einverstanden, dass mein Foto zur Erstellung meines Cartoons an einen KI-Dienst gesendet wird.',
        ],
    ];

    public function up(): void
    {
        $this->swap(0, 1);
    }

    public function down(): void
    {
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        DB::table('events')->whereNotNull('cartoon_config')->orderBy('id')->each(function (object $event) use ($from, $to): void {
            $config = json_decode($event->cartoon_config, true);

            if (! is_array($config)) {
                return;
            }

            $changed = false;

            foreach ($this->texts as $key => $versions) {
                if (($config[$key] ?? null) === $versions[$from]) {
                    $config[$key] = $versions[$to];
                    $changed = true;
                }
            }

            if ($changed) {
                DB::table('events')->where('id', $event->id)->update(['cartoon_config' => json_encode($config)]);
            }
        });
    }
};
