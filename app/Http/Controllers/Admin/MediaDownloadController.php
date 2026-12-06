<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DownloadMediaRequest;
use App\Models\ActivityLog;
use App\Models\Cartoon;
use App\Models\Event;
use App\Models\FotoUpload;
use App\Traits\StagesMediaFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaDownloadController extends Controller
{
    use StagesMediaFiles;

    public function index(): View
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $totals = FotoUpload::withArchived()
            ->toBase()
            ->selectRaw("event_id, COUNT(*) as uploads, SUM(CASE WHEN media_type = 'photo' THEN 1 ELSE 0 END) as photos, SUM(CASE WHEN media_type = 'video' THEN 1 ELSE 0 END) as videos, COALESCE(SUM(file_size), 0) as bytes")
            ->groupBy('event_id')
            ->get()
            ->keyBy('event_id');

        $events = Event::query()->latest('id')->get()->each(function (Event $event) use ($totals): void {
            $total = $totals->get($event->id);
            $event->uploads_count = (int) ($total->uploads ?? 0);
            $event->photos_count = (int) ($total->photos ?? 0);
            $event->videos_count = (int) ($total->videos ?? 0);
            $event->uploads_bytes = (int) ($total->bytes ?? 0);
        });

        $summary = [
            'uploads' => (int) $totals->sum('uploads'),
            'photos' => (int) $totals->sum('photos'),
            'videos' => (int) $totals->sum('videos'),
            'bytes' => (int) $totals->sum('bytes'),
        ];

        $recentUploads = FotoUpload::withArchived()
            ->with('event:id,name,slug')
            ->latest()
            ->limit(6)
            ->get();

        return view('admin.media-downloads.index', [
            'events' => $events,
            'summary' => $summary,
            'recentUploads' => $recentUploads,
        ]);
    }

    public function download(DownloadMediaRequest $request): BinaryFileResponse|RedirectResponse
    {
        $filters = $request->validated();
        $query = $this->filteredUploadsQuery($filters);
        $cartoons = $request->boolean('include_cartoons') ? $this->finishedCartoonsQuery($filters) : null;

        if (! (clone $query)->exists() && ! $cartoons?->exists()) {
            return back()
                ->withInput()
                ->with('error', 'No uploaded media matches those filters.');
        }

        $temporaryDirectory = $this->mediaStagingDirectory();

        $archiveName = $this->archiveName($filters);
        $archivePath = $temporaryDirectory.DIRECTORY_SEPARATOR.Str::uuid().'-'.$archiveName;
        $manifestPath = $temporaryDirectory.DIRECTORY_SEPARATOR.Str::uuid().'-manifest.csv';

        try {
            [$addFile, $closeArchive] = $this->createArchive($archivePath);
        } catch (\RuntimeException $exception) {
            report($exception);

            return back()->withInput()->with('error', 'ZIP downloads are not available on this server.');
        }

        $manifest = null;
        if ($request->boolean('include_manifest')) {
            $manifest = fopen($manifestPath, 'wb');

            if ($manifest !== false) {
                fputcsv($manifest, [
                    'Archive path',
                    'Event',
                    'Media type',
                    'Original filename',
                    'Uploader name',
                    'Uploader phone',
                    'Status',
                    'Uploaded at',
                    'File size',
                    'MIME type',
                ]);
            }
        }

        $filesAdded = 0;

        $query->with('event:id,name,slug')
            ->lazyById(200)
            ->each(function (FotoUpload $upload) use ($addFile, $manifest, &$filesAdded): void {
                $localPath = $this->stageMediaFile($upload->file_path);

                if ($localPath === null) {
                    return;
                }

                $archivePath = $this->uploadArchivePath($upload);
                $addFile($localPath, $archivePath);
                $filesAdded++;

                if (is_resource($manifest)) {
                    fputcsv($manifest, [
                        $this->safeCsvValue($archivePath),
                        $this->safeCsvValue($upload->event?->name),
                        $upload->media_type,
                        $this->safeCsvValue($upload->original_filename),
                        $this->safeCsvValue($upload->uploader_name),
                        $this->safeCsvValue($upload->uploader_phone),
                        $upload->status,
                        $upload->created_at?->toIso8601String(),
                        $upload->file_size,
                        $upload->mime_type,
                    ]);
                }
            });

        $cartoons?->with('event:id,name,slug')
            ->lazyById(200)
            ->each(function (Cartoon $cartoon) use ($addFile, $manifest, &$filesAdded): void {
                $source = $cartoon->framed_path ?: $cartoon->raw_path;
                $localPath = $source ? $this->stageMediaFile($source) : null;

                if ($localPath === null) {
                    return;
                }

                $archivePath = $this->cartoonArchivePath($cartoon);
                $addFile($localPath, $archivePath);
                $filesAdded++;

                if (is_resource($manifest)) {
                    fputcsv($manifest, [
                        $this->safeCsvValue($archivePath),
                        $this->safeCsvValue($cartoon->event?->name),
                        'cartoon',
                        $cartoon->downloadName(),
                        '',
                        '',
                        $cartoon->status,
                        $cartoon->created_at?->toIso8601String(),
                        '',
                        'image/jpeg',
                    ]);
                }
            });

        if (is_resource($manifest)) {
            fclose($manifest);
            $addFile($manifestPath, 'manifest.csv');
        }

        $closeArchive();
        unset($addFile, $closeArchive);
        $this->discardStagedMediaFiles();
        File::delete($manifestPath);

        if ($filesAdded === 0 || ! File::exists($archivePath)) {
            File::delete($archivePath);

            return back()
                ->withInput()
                ->with('error', 'The matching uploads are no longer available in storage.');
        }

        ActivityLog::record('media.downloaded', [
            'event_id' => $filters['event_id'] ?? null,
            'media_type' => $filters['media_type'],
            'status' => $filters['status'],
            'cartoons' => $request->boolean('include_cartoons'),
            'files' => $filesAdded,
        ], isset($filters['event_id']) ? (int) $filters['event_id'] : null);

        return response()
            ->download($archivePath, $archiveName, ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend(true);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function filteredUploadsQuery(array $filters): Builder
    {
        return FotoUpload::withArchived(fn (Builder $query) => $query
            ->when(
                $filters['event_id'] ?? null,
                fn (Builder $query, mixed $eventId) => $query->where('event_id', $eventId)
            )
            ->when(
                $filters['media_type'] !== 'all',
                fn (Builder $query) => $query->where('media_type', $filters['media_type'])
            )
            ->when(
                $filters['status'] !== 'all',
                fn (Builder $query) => $query->where('status', $filters['status'])
            ))
            ->orderBy('id');
    }

    /**
     * Finished guest cartoons in the chosen event (or all events), oldest first.
     * The moderation and media type filters are for uploads and don't apply.
     *
     * @param  array<string, mixed>  $filters
     */
    private function finishedCartoonsQuery(array $filters): Builder
    {
        return Cartoon::query()
            ->guest()
            ->where('status', Cartoon::STATUS_DONE)
            ->when($filters['event_id'] ?? null, fn (Builder $query, mixed $eventId) => $query->where('event_id', $eventId))
            ->orderBy('id');
    }

    private function cartoonArchivePath(Cartoon $cartoon): string
    {
        $eventFolder = Str::slug($cartoon->event?->slug ?: $cartoon->event?->name ?: 'event-'.$cartoon->event_id);

        return $eventFolder.'/cartoons/'.str_pad((string) $cartoon->id, 6, '0', STR_PAD_LEFT).'-'.$cartoon->downloadName();
    }

    /**
     * @return array{0: callable(string, string): void, 1: callable(): void}
     */
    private function createArchive(string $archivePath): array
    {
        if (class_exists(\ZipArchive::class)) {
            $archive = new \ZipArchive;

            if ($archive->open($archivePath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Unable to create the ZIP archive.');
            }

            return [
                static function (string $filePath, string $archiveFilePath) use ($archive): void {
                    $archive->addFile($filePath, $archiveFilePath);
                },
                static function () use ($archive): void {
                    $archive->close();
                },
            ];
        }

        if (class_exists(\PharData::class)) {
            $archive = new \PharData($archivePath, 0, null, \Phar::ZIP);

            return [
                static function (string $filePath, string $archiveFilePath) use ($archive): void {
                    $archive->addFile($filePath, $archiveFilePath);
                },
                static function () use (&$archive): void {
                    unset($archive);
                },
            ];
        }

        throw new \RuntimeException('No ZIP archive extension is installed.');
    }

    private function uploadArchivePath(FotoUpload $upload): string
    {
        $eventFolder = Str::slug($upload->event?->slug ?: $upload->event?->name ?: 'event-'.$upload->event_id);
        $typeFolder = $upload->isVideo() ? 'videos' : 'images';
        $originalName = basename($upload->original_filename ?: $upload->file_path);
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', $originalName) ?: basename($upload->file_path);

        return $eventFolder.'/'.$typeFolder.'/'.str_pad((string) $upload->id, 6, '0', STR_PAD_LEFT).'-'.$safeName;
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function archiveName(array $filters): string
    {
        $scope = 'all-events';

        if (! empty($filters['event_id'])) {
            $scope = Event::query()->whereKey($filters['event_id'])->value('slug') ?: 'event-'.$filters['event_id'];
        }

        $media = $filters['media_type'] === 'all' ? 'media' : Str::plural($filters['media_type']);
        $status = $filters['status'] === 'all' ? '' : '-'.$filters['status'];

        return 'eventbomb-'.$scope.'-'.$media.$status.'-'.now()->format('Y-m-d-His').'.zip';
    }

    private function safeCsvValue(?string $value): string
    {
        $value ??= '';

        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }
}
