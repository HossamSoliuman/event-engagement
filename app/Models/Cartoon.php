<?php

namespace App\Models;

use App\Traits\ReferencesMediaFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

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

    protected $fillable = [
        'event_id',
        'uploader_session',
        'visitor_id',
        'is_test',
        'photo_path',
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
     * - a speech bubble from the scene when bubbles are on.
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

        $bubble = $config['bubbles_enabled'] && $scene['bubbles'] !== []
            ? $scene['bubbles'][array_rand($scene['bubbles'])]
            : null;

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
