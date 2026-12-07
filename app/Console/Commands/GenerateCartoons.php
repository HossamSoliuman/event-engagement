<?php

namespace App\Console\Commands;

use App\Traits\FramesCartoons;
use App\Traits\GeneratesCartoons;
use App\Traits\StagesMediaFiles;
use Illuminate\Console\Command;

class GenerateCartoons extends Command
{
    use FramesCartoons, GeneratesCartoons, StagesMediaFiles;

    protected $signature = 'cartoons:generate';

    protected $description = 'Turn pending cartoon photos into framed cartoons through the OpenAI image API';

    public function handle(): int
    {
        if (blank(config('services.openai.key'))) {
            $this->error('OPENAI_API_KEY is not set.');

            return self::FAILURE;
        }

        if (config('cartoon.paused')) {
            $this->info('Cartoons are paused (CARTOON_PAUSED).');

            return self::SUCCESS;
        }

        $tally = $this->generatePendingCartoons(fn (string $line) => $this->line($line));

        $this->info(sprintf('%d done, %d failed, %d to try again.', $tally['done'], $tally['failed'], $tally['retried']));

        return self::SUCCESS;
    }
}
