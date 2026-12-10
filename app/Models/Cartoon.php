<?php

namespace App\Models;

use App\Traits\ReferencesMediaFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

/**
 * One guest selfie (or admin test photo) turned into a sponsor-branded cartoon.
 * The look (sport, style, scene, sponsors, logo placement, bubble) is assigned
 * when the row is created; `cartoons:generate` makes the image later.
 */
class Cartoon extends Model
{
    use HasFactory, ReferencesMediaFiles;

    /** @var list<string> */
    public const MEDIA_COLUMNS = ['photo_path', 'raw_path', 'framed_path', 'thumbnail_path'];

    public const STATUS_PENDING = 'pending';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_DONE = 'done';

    public const STATUS_FAILED = 'failed';

    /** What a guest reads when OpenAI refuses a photo. */
    public const REFUSED_MESSAGE = 'This photo could not be turned into a cartoon. Please try another photo.';

    /** Longest edge a stored photo keeps; the image model never needs more. */
    private const PHOTO_EDGE = 1536;

    protected $fillable = [
        'event_id',
        'uploader_session',
        'visitor_id',
        'is_test',
        'photo_path',
        'photo_hash',
        'raw_path',
        'framed_path',
        'thumbnail_path',
        'status',
        'sport',
        'style',
        'scene',
        'placement',
        'bubble',
        'main_sponsor_id',
        'co_sponsor_id',
        'prompt',
        'error',
        'attempts',
        'output_tokens',
        'claimed_at',
        'finished_at',
        'foto_upload_id',
    ];

    protected $casts = [
        'is_test' => 'boolean',
        'attempts' => 'integer',
        'output_tokens' => 'integer',
        'claimed_at' => 'datetime',
        'finished_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::deleting(fn (Cartoon $cartoon) => Storage::disk('media')->delete($cartoon->mediaPaths()->all()));
    }

    /**
     * Stores the photo, assigns the look and puts the new cartoon in line for
     * the generator. On hosts without a scheduler the generator runs right
     * after the response instead.
     *
     * @param  array<string, mixed>  $attributes  who it is for (visitor, session) or that it is a test
     * @param  array{main_sponsor_id?: int|null, placement?: string|null, style?: string|null, scene?: string|null}  $choice
     */
    public static function start(Event $event, UploadedFile $photo, array $attributes = [], array $choice = []): self
    {
        $cartoon = $event->cartoons()->create([
            ...self::assignLook($event, $choice),
            ...$attributes,
            'photo_path' => self::storePhoto($event, $photo),
            'status' => self::STATUS_PENDING,
        ]);

        if (config('cartoon.run_after_response')) {
            dispatch(fn () => Artisan::call('cartoons:generate'))->afterResponse();
        }

        return $cartoon;
    }

    /**
     * Stores a photo upright, at most PHOTO_EDGE pixels on its long edge, as JPEG.
     */
    public static function storePhoto(Event $event, UploadedFile $file): string
    {
        $image = Image::make($file->getRealPath());

        if (function_exists('exif_read_data')) {
            try {
                $image->orientate();
            } catch (\Throwable) {
            }
        }

        $image->resize(self::PHOTO_EDGE, self::PHOTO_EDGE, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
        });

        $path = "cartoons/event-{$event->id}/photo-".Str::uuid().'.jpg';
        Storage::disk('media')->put($path, (string) $image->encode('jpg', 90));

        return $path;
    }

    /**
     * Reads a guest photo before anything is stored or paid for: its upright
     * size and a 64-bit fingerprint (difference hash) that stays the same when
     * the photo is re-saved or resized. Null when the file isn't a readable image.
     *
     * @return array{width: int, height: int, hash: string}|null
     */
    public static function inspectPhoto(UploadedFile $file): ?array
    {
        try {
            $image = Image::make($file->getRealPath());
        } catch (\Throwable) {
            return null;
        }

        if (function_exists('exif_read_data')) {
            try {
                $image->orientate();
            } catch (\Throwable) {
            }
        }

        $width = $image->width();
        $height = $image->height();
        $image->greyscale()->resize(9, 8);

        $bits = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $bits .= $image->pickColor($x, $y)[0] < $image->pickColor($x + 1, $y)[0] ? '1' : '0';
            }
        }

        $image->destroy();

        $hash = implode('', array_map(fn (string $nibble) => dechex(bindec($nibble)), str_split($bits, 4)));

        return ['width' => $width, 'height' => $height, 'hash' => $hash];
    }

    /**
     * How many of the 64 bits two photo fingerprints differ in.
     */
    public static function photoDistance(string $first, string $second): int
    {
        $distance = 0;

        foreach (str_split(strtolower($first)) as $index => $nibble) {
            $distance += substr_count(decbin(hexdec($nibble) ^ hexdec($second[$index] ?? '0')), '1');
        }

        return $distance;
    }

    /**
     * Cartoons made today across every event, admin tests included.
     */
    public static function madeToday(): int
    {
        return static::query()->counted()->where('created_at', '>=', now()->startOfDay())->count();
    }

    public static function dailyLimitReached(): bool
    {
        $limit = (int) config('cartoon.daily_limit');

        return $limit > 0 && static::madeToday() >= $limit;
    }

    /**
     * Estimated USD spent on cartoons today, or null without a token price.
     */
    public static function spentToday(): ?float
    {
        $price = config('cartoon.output_token_price');

        if (! is_numeric($price)) {
            return null;
        }

        $tokens = (int) static::query()->where('created_at', '>=', now()->startOfDay())->sum('output_tokens');

        return $tokens / 1_000_000 * (float) $price;
    }

    public static function dailySpendLimitReached(): bool
    {
        $limit = config('cartoon.daily_spend_limit');
        $spent = static::spentToday();

        return is_numeric($limit) && $spent !== null && $spent >= (float) $limit;
    }

    /**
     * Puts a failed cartoon back in line for a fresh pair of attempts.
     */
    public function retry(): void
    {
        $this->forceFill([
            'status' => self::STATUS_PENDING,
            'attempts' => 0,
            'error' => null,
            'claimed_at' => null,
            'finished_at' => null,
        ])->save();
    }

    /**
     * Puts a finished guest cartoon into the Foto Queue as a pending photo when
     * the event sends cartoons there, so moderators approve it onto the
     * vidiwall like any upload. The queue gets its own copy of the file.
     */
    public function sendToFotoQueue(): void
    {
        $this->loadMissing('event');

        if ($this->is_test || $this->foto_upload_id || ! $this->isDone() || ! $this->event->cartoonConfig()['send_to_foto_queue']) {
            return;
        }

        [$filePath, $thumbnailPath, $size] = $this->copyForFotoQueue();

        if ($filePath === null) {
            return;
        }

        $foto = FotoUpload::create([
            'event_id' => $this->event_id,
            'visitor_id' => $this->visitor_id,
            'file_path' => $filePath,
            'thumbnail_path' => $thumbnailPath,
            'media_type' => 'photo',
            'original_filename' => $this->downloadName(),
            'file_size' => $size,
            'mime_type' => 'image/jpeg',
            'uploader_session' => $this->uploader_session,
            'status' => 'pending',
        ]);

        $this->forceFill(['foto_upload_id' => $foto->id])->save();
    }

    /**
     * After a re-frame, the Foto Queue's copy shows the new frame too.
     */
    public function refreshFotoQueueCopy(): void
    {
        $foto = $this->fotoUpload;

        if (! $foto) {
            return;
        }

        [$filePath, $thumbnailPath, $size] = $this->copyForFotoQueue();

        if ($filePath === null) {
            return;
        }

        $previous = array_filter([$foto->file_path, $foto->thumbnail_path]);
        $foto->update(['file_path' => $filePath, 'thumbnail_path' => $thumbnailPath, 'file_size' => $size]);
        Storage::disk('media')->delete($previous);
    }

    /**
     * Copies the framed cartoon and its thumbnail into the event's Foto Queue
     * folder. Read and written rather than copied on the disk, which fails
     * silently between some buckets.
     *
     * @return array{0: string|null, 1: string|null, 2: int}
     */
    private function copyForFotoQueue(): array
    {
        $disk = Storage::disk('media');
        $source = $this->framed_path ?: $this->raw_path;

        if (! $source || ! $disk->exists($source)) {
            return [null, null, 0];
        }

        $directory = "fotos/event-{$this->event_id}";
        $name = "cartoon-{$this->id}-".Str::random(8);
        $contents = $disk->get($source);
        $filePath = "{$directory}/{$name}.".(pathinfo($source, PATHINFO_EXTENSION) ?: 'jpg');
        $disk->put($filePath, $contents);

        $thumbnailPath = null;

        if ($this->thumbnail_path && $disk->exists($this->thumbnail_path)) {
            $thumbnailPath = "{$directory}/thumb_{$name}.jpg";
            $disk->put($thumbnailPath, $disk->get($this->thumbnail_path));
        }

        return [$filePath, $thumbnailPath, strlen($contents)];
    }

    /**
     * How many cartoons the generator makes before this one: 0 once it is
     * being made. Admin tests go first.
     */
    public function positionInLine(): int
    {
        if (! $this->isPending()) {
            return 0;
        }

        return static::query()
            ->where('status', self::STATUS_PENDING)
            ->where(fn (Builder $query) => $query->where('is_test', true)->orWhere('id', '<', $this->id))
            ->whereKeyNot($this->id)
            ->count();
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function mainSponsor(): BelongsTo
    {
        return $this->belongsTo(CartoonSponsor::class, 'main_sponsor_id');
    }

    public function coSponsor(): BelongsTo
    {
        return $this->belongsTo(CartoonSponsor::class, 'co_sponsor_id');
    }

    public function fotoUpload(): BelongsTo
    {
        return $this->belongsTo(FotoUpload::class);
    }

    /**
     * Guest cartoons, leaving out the admin's test runs.
     */
    public function scopeGuest(Builder $query): Builder
    {
        return $query->where('is_test', false);
    }

    public function scopeTest(Builder $query): Builder
    {
        return $query->where('is_test', true);
    }

    /**
     * Pending cartoons the generator may draw: admin tests always, guest
     * cartoons only while their event is active with the module on.
     */
    public function scopeClaimable(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)->where(fn (Builder $query) => $query
            ->where('is_test', true)
            ->orWhereHas('event', fn (Builder $event) => $event->where('is_active', true)->where('module_cartoon', true)));
    }

    /**
     * The guest's photos the safety filter turned away.
     */
    public function scopeRefused(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_FAILED)->where('error', self::REFUSED_MESSAGE);
    }

    /**
     * Cartoons that use up the event's and the guest's allowance: every one
     * that is waiting, being made or made. Failed ones give the try back.
     */
    public function scopeCounted(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_FAILED);
    }

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isProcessing(): bool
    {
        return $this->status === self::STATUS_PROCESSING;
    }

    public function isDone(): bool
    {
        return $this->status === self::STATUS_DONE;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    public function isWaiting(): bool
    {
        return $this->isPending() || $this->isProcessing();
    }

    /**
     * Whether the AI draws the main sponsor's logo into the scene.
     */
    public function drawsLogo(): bool
    {
        return $this->main_sponsor_id !== null && $this->placement !== CartoonSponsor::FRAME_ONLY;
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->mediaUrl($this->photo_path);
    }

    public function getRawUrlAttribute(): ?string
    {
        return $this->mediaUrl($this->raw_path);
    }

    /**
     * The finished cartoon: framed, or the AI image itself when the frame is off.
     */
    public function getFramedUrlAttribute(): ?string
    {
        return $this->mediaUrl($this->framed_path ?: $this->raw_path);
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        return $this->mediaUrl($this->thumbnail_path) ?? $this->framed_url;
    }

    public function styleName(): string
    {
        return config("cartoon.styles.{$this->style}.name", $this->style);
    }

    public function sportName(): string
    {
        return config("cartoon.sports.{$this->sport}", $this->sport);
    }

    public function sceneName(): string
    {
        return self::sceneCatalog()[$this->scene]['name'] ?? $this->scene;
    }

    public function placementName(): string
    {
        return $this->placement === CartoonSponsor::FRAME_ONLY
            ? 'Frame only'
            : config("cartoon.placements.{$this->placement}.name", $this->placement);
    }

    /**
     * The file name a download is saved under.
     */
    public function downloadName(): string
    {
        $extension = $this->framed_path ? pathinfo($this->framed_path, PATHINFO_EXTENSION) : 'png';

        return "cartoon-{$this->id}.".($extension ?: 'jpg');
    }

    /**
     * The exact text sent to the image model. Count-neutral, so it works for a
     * selfie of one person and a group photo alike.
     */
    public function prompt(): string
    {
        $style = config("cartoon.styles.{$this->style}.prompt");
        $action = self::sceneCatalog()[$this->scene]['action'] ?? '';
        $drawsLogo = $this->drawsLogo();
        $hasBubble = filled($this->bubble);

        $sentences = [
            "Turn every person in the first photo into {$style}.",
            'Keep every face clearly recognisable, with the same face shape, eyes, nose, smile, skin tone, hairline, facial hair and glasses, so friends instantly know who it is.',
            'Keep exactly as many main characters as there are people in the first photo; any crowd stays small in the background.',
            "Show {$action}.",
        ];

        if ($drawsLogo) {
            $placement = config("cartoon.placements.{$this->placement}.prompt");
            $sentences[] = "Show the logo from the second image on {$placement}, reproduced exactly with the same shape, colours and lettering.";

            if ($this->mainSponsor?->hasDarkCard()) {
                $sentences[] = 'Keep that logo on the dark background it has in the second image, so it stays readable.';
            }
        }

        if ($hasBubble) {
            $sentences[] = 'Add one comic speech bubble that says exactly "'.$this->bubble.'".';
        }

        $allowed = match (true) {
            $drawsLogo && $hasBubble => 'that logo and the speech bubble',
            $drawsLogo => 'that logo',
            $hasBubble => 'the speech bubble',
            default => null,
        };

        $sentences[] = $allowed
            ? "Apart from {$allowed}, add no text, letters, numbers, flags, rings or other logos anywhere."
            : 'Add no text, letters, numbers, flags, rings or logos anywhere.';
        $sentences[] = 'Portrait format, joyful mood, high detail.';

        return implode(' ', $sentences);
    }

    /**
     * Every scene keyed by its own key, with the sport it belongs to.
     *
     * @return array<string, array{sport: string, name: string, action: string, placements: list<string>, bubbles: list<string>}>
     */
    public static function sceneCatalog(): array
    {
        $scenes = [];

        foreach (config('cartoon.scenes') as $sport => $sportScenes) {
            foreach ($sportScenes as $key => $scene) {
                $scenes[$key] = ['sport' => $sport, ...$scene];
            }
        }

        return $scenes;
    }

    /**
     * Picks the look of a new cartoon within what the event allows:
     * - main sponsor by share among active main sponsors,
     * - sport and style by the least-used combination, ties broken at random,
     * - the least-used scene that can show one of the sponsor's placements,
     * - one placement both allow (or frame only),
     * - a co-sponsor by share among the other active co-sponsors, and
     * - the scene's least-used speech bubble when bubbles are on.
     * An admin test can fix the sponsor, placement, style and scene.
     *
     * @param  array{main_sponsor_id?: int|null, placement?: string|null, style?: string|null, scene?: string|null}  $choice
     * @return array{sport: string, style: string, scene: string, placement: string, bubble: string|null, main_sponsor_id: int|null, co_sponsor_id: int|null}
     */
    public static function assignLook(Event $event, array $choice = []): array
    {
        $config = $event->cartoonConfig();
        $sponsors = $event->cartoonSponsors()->ordered()->get();
        $active = $sponsors->where('is_active', true);

        $main = filled($choice['main_sponsor_id'] ?? null)
            ? $sponsors->firstWhere('id', (int) $choice['main_sponsor_id'])
            : self::pickByShare($active->filter(fn (CartoonSponsor $sponsor) => $sponsor->canBeMain()));

        $catalog = self::sceneCatalog();
        $sports = $config['sports'];
        $styles = filled($choice['style'] ?? null) ? [$choice['style']] : $config['styles'];
        $scenes = filled($choice['scene'] ?? null)
            ? array_intersect_key($catalog, [$choice['scene'] => true])
            : array_filter($catalog, fn (array $scene) => in_array($scene['sport'], $sports, true));

        $wanted = match (true) {
            filled($choice['placement'] ?? null) => $choice['placement'] === CartoonSponsor::FRAME_ONLY ? [] : [$choice['placement']],
            $main !== null => $main->drawnPlacements(),
            default => [],
        };

        $showing = array_filter($scenes, fn (array $scene) => array_intersect($scene['placements'], $wanted) !== []);

        if ($wanted !== [] && $showing !== []) {
            $scenes = $showing;
        } else {
            $wanted = [];
        }

        $used = $event->cartoons()->guest()->counted();
        $comboCounts = (clone $used)->selectRaw('sport, style, COUNT(*) as total')->groupBy('sport', 'style')->toBase()->get()
            ->mapWithKeys(fn (object $row) => ["{$row->sport}|{$row->style}" => (int) $row->total]);
        $sceneCounts = (clone $used)->selectRaw('scene, COUNT(*) as total')->groupBy('scene')->toBase()->pluck('total', 'scene');

        $combos = [];
        foreach (array_unique(array_column($scenes, 'sport')) as $sport) {
            foreach ($styles as $style) {
                $combos["{$sport}|{$style}"] = $comboCounts["{$sport}|{$style}"] ?? 0;
            }
        }

        [$sport, $style] = explode('|', self::leastUsed($combos));

        $sceneKey = self::leastUsed(collect($scenes)
            ->filter(fn (array $scene) => $scene['sport'] === $sport)
            ->map(fn (array $scene, string $key) => (int) ($sceneCounts[$key] ?? 0))
            ->all());
        $scene = $catalog[$sceneKey];

        $placements = array_values(array_intersect($scene['placements'], $wanted));
        $placement = $placements === [] ? CartoonSponsor::FRAME_ONLY : $placements[array_rand($placements)];

        $co = $config['co_sponsor_enabled']
            ? self::pickByShare($active->filter(fn (CartoonSponsor $sponsor) => $sponsor->canBeCo() && $sponsor->id !== $main?->id))
            : null;

        $bubble = null;

        if ($config['bubbles_enabled'] && $scene['bubbles'] !== []) {
            $bubbleCounts = $event->cartoons()->counted()->whereIn('bubble', $scene['bubbles'])
                ->selectRaw('bubble, COUNT(*) as total')->groupBy('bubble')->toBase()->pluck('total', 'bubble');

            $bubble = self::leastUsed(collect($scene['bubbles'])
                ->mapWithKeys(fn (string $text) => [$text => (int) ($bubbleCounts[$text] ?? 0)])
                ->all());
        }

        return [
            'sport' => $sport,
            'style' => $style,
            'scene' => $sceneKey,
            'placement' => $main ? $placement : CartoonSponsor::FRAME_ONLY,
            'bubble' => $bubble,
            'main_sponsor_id' => $main?->id,
            'co_sponsor_id' => $co?->id,
        ];
    }

    /**
     * A key with the lowest count, picked at random among equals.
     *
     * @param  array<string, int>  $counts
     */
    private static function leastUsed(array $counts): string
    {
        $lowest = min($counts);
        $keys = array_keys(array_filter($counts, fn (int $count) => $count === $lowest));

        return (string) $keys[array_rand($keys)];
    }

    /**
     * A sponsor picked at random, weighted by share. Null when there is none.
     *
     * @param  Collection<int, CartoonSponsor>  $sponsors
     */
    private static function pickByShare(Collection $sponsors): ?CartoonSponsor
    {
        $total = $sponsors->sum(fn (CartoonSponsor $sponsor) => max(1, $sponsor->share));

        if ($total === 0) {
            return null;
        }

        $ticket = random_int(1, $total);

        foreach ($sponsors as $sponsor) {
            $ticket -= max(1, $sponsor->share);

            if ($ticket <= 0) {
                return $sponsor;
            }
        }

        return $sponsors->last();
    }

    private function mediaUrl(?string $path): ?string
    {
        return $path ? Storage::disk('media')->url($path) : null;
    }
}
