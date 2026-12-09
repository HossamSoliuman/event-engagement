<?php

namespace App\Console\Commands;

use App\Models\Cartoon;
use App\Traits\FramesCartoons;
use App\Traits\GeneratesCartoons;
use App\Traits\StagesMediaFiles;
use Illuminate\Console\Command;

class GenerateCartoons extends Command
{
    use FramesCartoons, GeneratesCartoons, StagesMediaFiles;

    protected $signature = 'cartoons:generate
        {--watch : Keep running and start each new cartoon within a second of its upload}';

    protected $description = 'Turn pending cartoon photos into framed cartoons through the OpenAI image API';

    /** Seconds a watcher runs before it exits, so its process manager restarts it on fresh code and memory. */
    private const WATCH_SECONDS = 3600;

    public function handle(): int
    {
        if (blank(config('services.openai.key'))) {
            $this->error('OPENAI_API_KEY is not set.');

            return self::FAILURE;
        }

        if ($this->option('watch')) {
            return $this->watch();
        }

        if (config('cartoon.paused')) {
            $this->info('Cartoons are paused (CARTOON_PAUSED).');

            return self::SUCCESS;
        }

        $tally = $this->generatePendingCartoons(fn (string $line) => $this->line($line));

        $this->info(sprintf('%d done, %d failed, %d to try again.', $tally['done'], $tally['failed'], $tally['retried']));

        return self::SUCCESS;
    }

    /**
     * Looks for new cartoons every second. Run one watcher per parallel image
     * call so a new upload starts while other calls are still in flight. On
     * SIGTERM it claims nothing more and exits once its calls have finished.
     */
    private function watch(): int
    {
        if (extension_loaded('pcntl')) {
            $this->trap([SIGTERM, SIGINT], function (): void {
                $this->stopClaimingCartoons = true;
            });
        }

        $stopAt = microtime(true) + self::WATCH_SECONDS;

        while (! $this->stopClaimingCartoons && microtime(true) < $stopAt) {
            if (! config('cartoon.paused') && Cartoon::query()->claimable()->exists()) {
                $this->generatePendingCartoons(fn (string $line) => $this->line($line));
            }

            sleep(1);
        }

        return self::SUCCESS;
    }
}
