<?php

namespace App\Models;

use App\Traits\ReferencesMediaFiles;
use App\Traits\StagesMediaFiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use Intervention\Image\Image as InterventionImage;

/**
 * A sponsor whose logo goes into an event's cartoons: drawn into the scene by
 * the AI (main), shown small at the bottom of the frame (co), or either.
 */
class CartoonSponsor extends Model
{
    use HasFactory, ReferencesMediaFiles, StagesMediaFiles;

    /** @var list<string> */
    public const MEDIA_COLUMNS = ['logo_path', 'processed_logo_path'];

    public const ROLE_MAIN = 'main';

    public const ROLE_CO = 'co';

    public const ROLE_BOTH = 'both';

    /** @var array<string, string> */
    public const ROLES = [
        self::ROLE_MAIN => 'Main sponsor',
        self::ROLE_CO => 'Co-sponsor',
        self::ROLE_BOTH => 'Both',
    ];

    /** The placement value for a main sponsor the AI never draws: its logo is only on the frame. */
    public const FRAME_ONLY = 'frame_only';

    /** Longest edge of the processed logo; the frame card and the AI never need more. */
    private const PROCESSED_LOGO_EDGE = 1024;

    /** A corner colour this dark (R+G+B) means a transparent logo was flattened onto black. */
    private const BLACK_BACKGROUND_LIMIT = 90;

    /** The card a white or very light transparent logo sits on, where a white card would hide it. */
    private const LIGHT_LOGO_CARD = '#1f2937';

    /** Longest edge of the copy a logo's colours are counted on. */
    private const SAMPLE_EDGE = 400;

    protected $fillable = [
        'event_id',
        'name',
        'logo_path',
        'processed_logo_path',
        'card_color',
        'brand_color',
        'role',
        'placements',
        'share',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'placements' => 'array',
        'share' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function booted(): void
    {
        static::deleting(fn (CartoonSponsor $sponsor) => Storage::disk('media')->delete($sponsor->mediaPaths()->all()));
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function mainCartoons(): HasMany
    {
        return $this->hasMany(Cartoon::class, 'main_sponsor_id');
    }

    public function coCartoons(): HasMany
    {
        return $this->hasMany(Cartoon::class, 'co_sponsor_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function canBeMain(): bool
    {
        return in_array($this->role, [self::ROLE_MAIN, self::ROLE_BOTH], true);
    }

    public function canBeCo(): bool
    {
        return in_array($this->role, [self::ROLE_CO, self::ROLE_BOTH], true);
    }

    public function isFrameOnly(): bool
    {
        return $this->drawnPlacements() === [];
    }

    /**
     * The placements the AI may draw this sponsor's logo on, in catalog order.
     * Empty when the sponsor is frame only.
     *
     * @return list<string>
     */
    public function drawnPlacements(): array
    {
        $chosen = (array) ($this->placements ?? []);

        return array_values(array_intersect(array_keys(config('cartoon.placements')), $chosen));
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role] ?? $this->role;
    }

    /**
     * Whether the logo is a light one that needs the dark background it comes on.
     */
    public function hasDarkCard(): bool
    {
        if (! $this->card_color) {
            return false;
        }

        [$red, $green, $blue] = sscanf($this->card_color, '#%02x%02x%02x');

        return $red + $green + $blue < 240;
    }

    /**
     * What the admin list shows for the placements: their names, or "Frame only".
     */
    public function placementSummary(): string
    {
        $names = array_map(fn (string $key) => config("cartoon.placements.{$key}.name"), $this->drawnPlacements());

        return $names === [] ? 'Frame only' : implode(', ', $names);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? Storage::disk('media')->url($this->logo_path) : null;
    }

    public function getProcessedLogoUrlAttribute(): ?string
    {
        $path = $this->processed_logo_path ?: $this->logo_path;

        return $path ? Storage::disk('media')->url($path) : null;
    }

    /**
     * The logo every cartoon reuses: trimmed, flattened onto its card colour and
     * stored as PNG. A transparent logo goes onto white, or onto a dark card when
     * it is white itself; a transparent logo that arrived flattened onto black
     * (WhatsApp does this) is put back onto white unless that would hide it.
     * The brand colour is taken from the logo unless the admin set one.
     *
     * @param  string|null  $localPath  the logo as a local file, when it was just uploaded
     */
    public function processLogo(?string $localPath = null): void
    {
        $localPath ??= $this->stageMediaFile($this->logo_path);

        if ($localPath === null) {
            return;
        }

        $previous = $this->processed_logo_path;

        try {
            ['image' => $logo, 'card_color' => $cardColor] = self::prepareLogo($localPath);

            $path = "cartoons/sponsors/event-{$this->event_id}/".Str::uuid().'.png';
            Storage::disk('media')->put($path, (string) $logo->encode('png'));

            $this->forceFill([
                'processed_logo_path' => $path,
                'card_color' => $cardColor,
                'brand_color' => $this->brand_color ?: self::brandColorOf($logo, $cardColor),
            ])->save();
        } finally {
            $this->discardStagedMediaFiles();
        }

        if ($previous && $previous !== $this->processed_logo_path) {
            Storage::disk('media')->delete($previous);
        }
    }

    /**
     * Reads a logo (a local path or the file's contents) and returns it trimmed
     * and flattened, with the colour of the card it sits on. Shared with the
     * frame, which treats the event logo the same way when there is no sponsor.
     *
     * @return array{image: InterventionImage, card_color: string}
     */
    public static function prepareLogo(string $source): array
    {
        $logo = Image::make($source);
        $core = $logo->getCore();

        if (! imageistruecolor($core)) {
            imagepalettetotruecolor($core);
        }

        $corner = $logo->pickColor(2, 2, 'array');
        $transparent = ($corner[3] ?? 1) < 0.5;

        if ($transparent) {
            $logo->trim('transparent');
            $cardColor = self::hasLightOutline($logo) ? self::LIGHT_LOGO_CARD : '#ffffff';
            $logo = Image::canvas($logo->width(), $logo->height(), $cardColor)->insert($logo);
        } else {
            $logo->trim('top-left', null, 12);
            $cardColor = self::solidEdgeColor($logo) ?? sprintf('#%02x%02x%02x', $corner[0], $corner[1], $corner[2]);
        }

        $logo->resize(self::PROCESSED_LOGO_EDGE, self::PROCESSED_LOGO_EDGE, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
        });

        [$red, $green, $blue] = sscanf($cardColor, '#%02x%02x%02x');

        if ($red + $green + $blue < self::BLACK_BACKGROUND_LIMIT) {
            $onWhite = clone $logo;
            self::blackBackgroundToWhite($onWhite->getCore());

            if (self::visibleShare($onWhite, '#ffffff') >= self::visibleShare($logo, $cardColor) * 0.6) {
                $logo = $onWhite;
                $cardColor = '#ffffff';
            }
        }

        return ['image' => $logo, 'card_color' => $cardColor];
    }

    /**
     * Whether nothing of a logo would show, as with a white logo in a white
     * file. A transparent logo always gets a card it shows on.
     */
    public static function isBlankLogo(string $source): bool
    {
        $logo = Image::make($source);
        $corner = $logo->pickColor(2, 2, 'array');

        if (($corner[3] ?? 1) < 0.5) {
            return false;
        }

        return self::visibleShare($logo, sprintf('#%02x%02x%02x', $corner[0], $corner[1], $corner[2])) < 0.001;
    }

    /**
     * The share of a flattened logo's pixels that stand out from its card.
     */
    private static function visibleShare(InterventionImage $logo, string $cardColor): float
    {
        [$cardRed, $cardGreen, $cardBlue] = sscanf($cardColor, '#%02x%02x%02x');
        $gd = self::sampleOf($logo);
        $width = imagesx($gd);
        $height = imagesy($gd);
        $visible = 0;

        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                $rgb = imagecolorat($gd, $x, $y);
                $difference = abs((($rgb >> 16) & 255) - $cardRed) + abs((($rgb >> 8) & 255) - $cardGreen) + abs(($rgb & 255) - $cardBlue);
                $visible += $difference > 60 ? 1 : 0;
            }
        }

        return $visible / ($width * $height);
    }

    /**
     * Whether a transparent logo would vanish on a white card: its outline is
     * light more than dark. Only pixels touching the background count, so white
     * letters inside a coloured badge keep their white card.
     */
    private static function hasLightOutline(InterventionImage $logo): bool
    {
        $gd = self::sampleOf($logo);
        $width = imagesx($gd);
        $height = imagesy($gd);
        $isBackground = fn (int $x, int $y): bool => $x < 0 || $y < 0 || $x >= $width || $y >= $height
            || ((imagecolorat($gd, $x, $y) >> 24) & 127) > 63;
        $outline = 0;
        $light = 0;
        $dark = 0;

        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                if ($isBackground($x, $y)) {
                    continue;
                }

                if (! $isBackground($x - 1, $y) && ! $isBackground($x + 1, $y) && ! $isBackground($x, $y - 1) && ! $isBackground($x, $y + 1)) {
                    continue;
                }

                $rgb = imagecolorat($gd, $x, $y);
                $channels = [($rgb >> 16) & 255, ($rgb >> 8) & 255, $rgb & 255];
                $outline++;
                $light += min($channels) >= 200 ? 1 : 0;
                $dark += max($channels) <= 90 ? 1 : 0;
            }
        }

        return $light > $dark && $light > $outline * 0.2;
    }

    /**
     * A small copy of a logo for counting its colours.
     */
    private static function sampleOf(InterventionImage $logo): \GdImage
    {
        $sample = (clone $logo)->resize(self::SAMPLE_EDGE, self::SAMPLE_EDGE, function ($constraint) {
            $constraint->aspectRatio();
            $constraint->upsize();
        });

        return $sample->getCore();
    }

    /**
     * The colour of a solid band the logo sits in once its border is trimmed
     * (a logo on a yellow box inside a white file): all four corners agree.
     * Null when they don't, so the logo keeps the file's border colour.
     */
    private static function solidEdgeColor(InterventionImage $logo): ?string
    {
        $inset = max(4, (int) round(min($logo->width(), $logo->height()) * 0.03));
        $corners = collect([
            [$inset, $inset],
            [$logo->width() - 1 - $inset, $inset],
            [$inset, $logo->height() - 1 - $inset],
            [$logo->width() - 1 - $inset, $logo->height() - 1 - $inset],
        ])->map(fn (array $point) => $logo->pickColor($point[0], $point[1], 'array'));

        $first = $corners->first();
        $agree = $corners->every(fn (array $color) => abs($color[0] - $first[0]) + abs($color[1] - $first[1]) + abs($color[2] - $first[2]) < 30);

        return $agree ? sprintf('#%02x%02x%02x', $first[0], $first[1], $first[2]) : null;
    }

    /**
     * Re-composites a logo flattened onto black onto white: each pixel's
     * coverage is its brightness relative to the brightest colour in the logo,
     * and the part it does not cover becomes white.
     *
     * @param  \GdImage  $gd
     */
    private static function blackBackgroundToWhite($gd): void
    {
        $width = imagesx($gd);
        $height = imagesy($gd);
        $brightest = 1;

        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                $rgb = imagecolorat($gd, $x, $y);
                $brightest = max($brightest, (($rgb >> 16) & 255) + (($rgb >> 8) & 255) + ($rgb & 255));
            }
        }

        for ($x = 0; $x < $width; $x++) {
            for ($y = 0; $y < $height; $y++) {
                $rgb = imagecolorat($gd, $x, $y);
                $red = ($rgb >> 16) & 255;
                $green = ($rgb >> 8) & 255;
                $blue = $rgb & 255;
                $missing = (1 - min(1, ($red + $green + $blue) / $brightest)) * 255;

                imagesetpixel($gd, $x, $y, imagecolorallocate(
                    $gd,
                    (int) min(255, $red + $missing),
                    (int) min(255, $green + $missing),
                    (int) min(255, $blue + $missing),
                ));
            }
        }
    }

    /**
     * The colour the frame takes from this logo. A logo on a coloured card is
     * that colour; otherwise the most common colour that is not the card,
     * favouring saturated and darker colours, which carry a white logo card.
     */
    private static function brandColorOf(InterventionImage $logo, string $cardColor): string
    {
        [$cardRed, $cardGreen, $cardBlue] = sscanf($cardColor, '#%02x%02x%02x');

        if (! ($cardRed > 225 && $cardGreen > 225 && $cardBlue > 225)) {
            return $cardColor;
        }

        $sample = (clone $logo)->resize(64, 64, fn ($constraint) => $constraint->aspectRatio());
        $gd = $sample->getCore();
        $buckets = [];

        for ($x = 0; $x < imagesx($gd); $x++) {
            for ($y = 0; $y < imagesy($gd); $y++) {
                $rgb = imagecolorat($gd, $x, $y);
                $red = ($rgb >> 16) & 255;
                $green = ($rgb >> 8) & 255;
                $blue = $rgb & 255;

                if (abs($red - $cardRed) + abs($green - $cardGreen) + abs($blue - $cardBlue) < 90) {
                    continue;
                }

                $saturation = (max($red, $green, $blue) - min($red, $green, $blue)) / 255;
                $luminance = (0.299 * $red + 0.587 * $green + 0.114 * $blue) / 255;
                $key = ($red >> 5).'-'.($green >> 5).'-'.($blue >> 5);
                $buckets[$key] ??= ['score' => 0, 'red' => 0, 'green' => 0, 'blue' => 0, 'count' => 0];
                $buckets[$key]['score'] += (0.35 + $saturation) * (1.3 - $luminance);
                $buckets[$key]['red'] += $red;
                $buckets[$key]['green'] += $green;
                $buckets[$key]['blue'] += $blue;
                $buckets[$key]['count']++;
            }
        }

        if ($buckets === []) {
            return '#1f2937';
        }

        $top = collect($buckets)->sortByDesc('score')->first();

        return sprintf('#%02x%02x%02x', intdiv($top['red'], $top['count']), intdiv($top['green'], $top['count']), intdiv($top['blue'], $top['count']));
    }
}
