<?php

namespace App\Console\Commands;

use App\Models\Cartoon;
use App\Models\CartoonRefusal;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class PruneCartoons extends Command
{
    protected $signature = 'cartoons:prune
        {--dry-run : List what would be deleted without deleting anything}';

    protected $description = 'Delete guest selfies and raw AI images once an event is over (framed cartoons stay), old refused-upload records and stale staged copies';

    /** Staged copies older than this are leftovers of a run that died. */
    private const STAGED_FILE_HOURS = 6;

    public function handle(): int
    {
        $cutoff = now()->subDays(max(0, (int) config('cartoon.retention_days')));
        $disk = Storage::disk('media');
        $dryRun = (bool) $this->option('dry-run');
        $cleared = 0;

        Cartoon::query()
            ->whereIn('status', [Cartoon::STATUS_DONE, Cartoon::STATUS_FAILED])
            ->where(fn (Builder $query) => $query->whereNotNull('photo_path')->orWhereNotNull('raw_path'))
            ->whereHas('event', fn (Builder $query) => $query->whereNotNull('ends_at')->where('ends_at', '<', $cutoff))
            ->lazyById(200)
            ->each(function (Cartoon $cartoon) use ($disk, $dryRun, &$cleared): void {
                $keepRaw = $cartoon->isDone() && ! $cartoon->framed_path;
                $paths = array_filter([$cartoon->photo_path, $keepRaw ? null : $cartoon->raw_path]);

                if ($paths === []) {
                    return;
                }

                $cleared++;

                if ($dryRun) {
                    $this->line("  cartoon {$cartoon->id}: ".implode(', ', $paths));

                    return;
                }

                $disk->delete($paths);
                $cartoon->forceFill(['photo_path' => null, 'raw_path' => $keepRaw ? $cartoon->raw_path : null])->save();
            });

        $staged = $this->pruneStagedFiles($dryRun);

        $refusals = CartoonRefusal::query()->where('created_at', '<', now()->subDays(max(1, (int) config('cartoon.refusal_retention_days'))));
        $refused = $dryRun ? $refusals->count() : $refusals->delete();

        $this->info(sprintf(
            '%s the photos of %d cartoon(s), %d refused-upload record(s) and %d stale staged file(s).',
            $dryRun ? 'Would delete' : 'Deleted',
            $cleared,
            $refused,
            $staged,
        ));

        return self::SUCCESS;
    }

    /**
     * Local copies made for the image API or a ZIP download are deleted right
     * after use; this catches the ones a crashed run left behind.
     */
    private function pruneStagedFiles(bool $dryRun): int
    {
        $directory = storage_path('app/media-downloads');

        if (! File::isDirectory($directory)) {
            return 0;
        }

        $cutoff = now()->subHours(self::STAGED_FILE_HOURS)->getTimestamp();
        $stale = collect(File::files($directory))->filter(fn (\SplFileInfo $file) => $file->getMTime() < $cutoff);

        if (! $dryRun) {
            File::delete($stale->map(fn (\SplFileInfo $file) => $file->getPathname())->all());
        }

        return $stale->count();
    }
}
