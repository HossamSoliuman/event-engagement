<?php

namespace App\Models;

use App\Traits\ReferencesMediaFiles;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use HasFactory, ReferencesMediaFiles, SoftDeletes;

    /** @var list<string> */
    public const MEDIA_COLUMNS = ['qr_code_path', 'logo_path', 'sponsor_logo_path', 'background_image_path', 'quiz_end_sponsor_logo_path', 'vidiwall_background_path', 'vidiwall_qr_background_path'];

    /**
     * Guest page language modes: "switch" shows the EN/DE pill, "en" and "de" lock the page to one language.
     *
     * @var list<string>
     */
    public const GUEST_LANGUAGES = ['switch', 'en', 'de'];

    /**
     * How the vidiwall QR screen frames its call to action: "none" puts the text straight on the background,
     * "solid" and "glass" gather the headline, QR code and small text in one rounded panel.
     *
     * @var list<string>
     */
    public const QR_SCREEN_PANELS = ['none', 'solid', 'glass'];

    /**
     * Fonts every device already has. Google Fonts does not serve them, and one unknown
     * family fails the whole stylesheet request, so they are never asked for.
     *
     * @var list<string>
     */
    public const SYSTEM_FONTS = ['Arial', 'Arial Black', 'Helvetica', 'Helvetica Neue', 'Verdana', 'Tahoma', 'Trebuchet MS', 'Georgia', 'Times New Roman', 'Courier New', 'Impact', 'Segoe UI'];

    /**
     * What a lottery entry looks like once it is no longer a winner.
     *
     * @var array<string, mixed>
     */
    private const NOT_A_WINNER = ['is_winner' => false, 'won_at' => null, 'winner_rank' => null, 'prize' => null];

    protected $fillable = [
        'name',
        'slug',
        'subtitle',
        'description',
        'qr_code_path',
        'logo_path',
        'sponsor_logo_path',
        'background_image_path',
        'primary_color',
        'secondary_color',
        'accent_color',
        'is_active',
        'module_fotobomb',
        'module_lottery',
        'module_voting',
        'module_membership',
        'module_quiz',
        'module_fanclash',
        'module_survey',
        'module_cartoon',
        'fotobomb_title',
        'lottery_title',
        'voting_title',
        'membership_title',
        'quiz_title',
        'fanclash_title',
        'survey_title',
        'cartoon_title',
        'fotobomb_desc',
        'lottery_desc',
        'voting_desc',
        'membership_desc',
        'quiz_desc',
        'fanclash_desc',
        'fanclash_bg_color',
        'fanclash_accent_color',
        'survey_desc',
        'cartoon_desc',
        'cartoon_config',
        'quiz_winner_text',
        'quiz_end_sponsor_logo_path',
        'voting_options',
        'voting_closed',
        'lottery_drawn',
        'lottery_winner_id',
        'vidiwall_slideshow_mode',
        'vidiwall_slideshow_interval',
        'vidiwall_photo_seconds',
        'vidiwall_photos_per_screen',
        'vidiwall_overlay_text',
        'vidiwall_frame_config',
        'vidiwall_background_path',
        'vidiwall_qr_background_path',
        'vidiwall_qr_headline',
        'vidiwall_qr_small_text',
        'vidiwall_qr_text_color',
        'vidiwall_qr_panel',
        'vidiwall_qr_panel_color',
        'landing_style',
        'landing_wordmark',
        'landing_hero_title',
        'landing_hero_sub',
        'landing_design',
        'landing_module_order',
        'privacy_policy_text',
        'starts_at',
        'ends_at',
        'privacy_policy_text',
        'privacy_policy_url',
        'font_heading',
        'font_body',
        'tile_fotobomb_config',
        'tile_voting_config',
        'tile_lottery_config',
        'tile_membership_config',
        'tile_quiz_config',
        'tile_fanclash_config',
        'tile_survey_config',
        'tile_cartoon_config',
        'lottery_extra_fields',
        'membership_extra_fields',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'voting_options' => 'array',
        'is_active' => 'boolean',
        'module_fotobomb' => 'boolean',
        'module_lottery' => 'boolean',
        'module_voting' => 'boolean',
        'module_membership' => 'boolean',
        'module_quiz' => 'boolean',
        'module_fanclash' => 'boolean',
        'module_survey' => 'boolean',
        'module_cartoon' => 'boolean',
        'voting_closed' => 'boolean',
        'voting_ends_at' => 'datetime',
        'lottery_drawn' => 'boolean',
        'vidiwall_slideshow_mode' => 'boolean',
        'vidiwall_photo_seconds' => 'integer',
        'vidiwall_photos_per_screen' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'archived_at' => 'datetime',
        'vidiwall_frame_config' => 'array',
        'landing_design' => 'array',
        'landing_module_order' => 'array',
        'tile_fotobomb_config' => 'array',
        'tile_voting_config' => 'array',
        'tile_lottery_config' => 'array',
        'tile_membership_config' => 'array',
        'tile_quiz_config' => 'array',
        'tile_fanclash_config' => 'array',
        'tile_survey_config' => 'array',
        'tile_cartoon_config' => 'array',
        'cartoon_config' => 'array',
        'lottery_extra_fields' => 'array',
        'membership_extra_fields' => 'array',
    ];

    /**
     * Events the admin still works with, so not in the archive.
     */
    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }

    /**
     * Finished events the admin has put away.
     */
    public function scopeArchived(Builder $query): Builder
    {
        return $query->whereNotNull('archived_at');
    }

    /**
     * Events guests can open: switched on and not archived.
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->current()->where('is_active', true);
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    public function isLive(): bool
    {
        return $this->is_active && ! $this->isArchived();
    }

    public function hasEnded(): bool
    {
        return (bool) $this->ends_at?->isPast();
    }

    /**
     * The day or days the event runs, such as "21 – 22 Nov 2026", or null when it has no dates.
     */
    public function dateRange(): ?string
    {
        $start = $this->starts_at ?? $this->ends_at;
        $end = $this->ends_at ?? $this->starts_at;

        if ($start === null || $start->isSameDay($end)) {
            return $start?->format('j M Y');
        }

        $startFormat = match (true) {
            $start->isSameMonth($end) => 'j',
            $start->isSameYear($end) => 'j M',
            default => 'j M Y',
        };

        return $start->format($startFormat).' – '.$end->format('j M Y');
    }

    /**
     * Puts the event away: it leaves the event list and goes offline. The
     * active switch stays as it is, so restoring brings back the same state.
     */
    public function archive(): void
    {
        if (! $this->isArchived()) {
            $this->forceFill(['archived_at' => now()])->save();
            ActivityLog::record('event.archived', ['name' => $this->name], $this->id);
        }
    }

    public function unarchive(): void
    {
        if ($this->isArchived()) {
            $this->forceFill(['archived_at' => null])->save();
            ActivityLog::record('event.restored', ['name' => $this->name], $this->id);
        }
    }

    public function fotoUploads()
    {
        return $this->hasMany(FotoUpload::class);
    }

    public function archivedFotoUploads(): HasMany
    {
        return $this->hasMany(ArchivedFotoUpload::class);
    }

    /**
     * Every upload of every day: the Foto Queue's and the archived ones, read-only.
     */
    public function allFotoUploads(): Builder
    {
        return FotoUpload::withArchived(fn (Builder $query) => $query->where('event_id', $this->id));
    }

    /**
     * Approved uploads in the order the vidiwall plays them.
     */
    public function playlist(): HasMany
    {
        return $this->fotoUploads()->inPlaylist();
    }

    public function vidiwallPlayer(): HasOne
    {
        return $this->hasOne(VidiwallPlayer::class);
    }

    /**
     * The event's vidiwall player, created stopped the first time it is needed.
     */
    public function player(): VidiwallPlayer
    {
        $player = $this->vidiwallPlayer ?? $this->vidiwallPlayer()->createOrFirst([]);
        $player->setRelation('event', $this);
        $this->setRelation('vidiwallPlayer', $player);

        return $player;
    }

    /**
     * Lets the player move on if its current item is done, then returns it.
     * Null when no one has used the player for this event yet (it is stopped).
     */
    public function syncPlayer(?int $finishedFotoId = null, ?int $finishedRevision = null): ?VidiwallPlayer
    {
        $player = $this->vidiwallPlayer?->setRelation('event', $this);
        $player?->sync($finishedFotoId, $finishedRevision);

        return $player;
    }

    public function onScreenFoto(): ?FotoUpload
    {
        return $this->vidiwallPlayer?->setRelation('event', $this)->screenFoto();
    }

    /**
     * Every item on the vidiwall right now: the page the player is showing.
     *
     * @return list<int>
     */
    public function onScreenFotoIds(): array
    {
        return $this->vidiwallPlayer?->pageIds() ?? [];
    }

    /**
     * How many photos the vidiwall shows at once, one of VidiwallPlayer::PHOTOS_PER_SCREEN.
     */
    public function photosPerScreen(): int
    {
        $count = (int) $this->vidiwall_photos_per_screen;

        return in_array($count, VidiwallPlayer::PHOTOS_PER_SCREEN, true) ? $count : 1;
    }

    public function lotteryEntries(): HasMany
    {
        return $this->hasMany(LotteryEntry::class);
    }

    /**
     * Winners in the order they were drawn.
     */
    public function lotteryWinners(): HasMany
    {
        return $this->lotteryEntries()->where('is_winner', true)->orderBy('winner_rank')->orderBy('won_at')->orderBy('id');
    }

    public function lotteryScreen(): HasOne
    {
        return $this->hasOne(LotteryScreen::class);
    }

    /**
     * The lottery's vidiwall settings and show, created with the defaults the
     * first time they are needed.
     */
    public function lotteryShow(): LotteryScreen
    {
        $screen = $this->lotteryScreen ?? $this->lotteryScreen()->createOrFirst([]);
        $screen->setRelation('event', $this);
        $this->setRelation('lotteryScreen', $screen);

        return $screen;
    }

    public function votes()
    {
        return $this->hasMany(Vote::class);
    }

    public function votingScreen(): HasOne
    {
        return $this->hasOne(VotingScreen::class);
    }

    /**
     * The vote's vidiwall settings and show, created with the defaults the
     * first time they are needed.
     */
    public function votingShow(): VotingScreen
    {
        $screen = $this->votingScreen ?? $this->votingScreen()->createOrFirst([]);
        $screen->setRelation('event', $this);
        $this->setRelation('votingScreen', $screen);

        return $screen;
    }

    /**
     * Opens voting, for the given number of minutes or, with 0, until it is
     * closed by hand.
     */
    public function openVoting(int $minutes = 0): void
    {
        $this->forceFill([
            'voting_closed' => false,
            'voting_ends_at' => $minutes > 0 ? now()->addMinutes($minutes) : null,
        ])->save();
    }

    public function closeVoting(): void
    {
        $this->forceFill(['voting_closed' => true, 'voting_ends_at' => null])->save();
    }

    /**
     * Gives a running voting timer more time.
     */
    public function extendVoting(int $seconds): void
    {
        if ($this->voting_closed || ! $this->voting_ends_at) {
            return;
        }

        $this->forceFill(['voting_ends_at' => $this->voting_ends_at->copy()->addSeconds($seconds)])->save();
    }

    /**
     * Closes voting once its timer has run out. Whoever asks first closes it;
     * the conditional update keeps two requests at the same moment from both
     * doing so.
     */
    public function closeVotingWhenTimeIsUp(): void
    {
        if ($this->voting_closed || ! $this->voting_ends_at || $this->voting_ends_at->isFuture()) {
            return;
        }

        static::query()->whereKey($this->id)
            ->where('voting_closed', false)
            ->where('voting_ends_at', '<=', now())
            ->update(['voting_closed' => true]);

        $this->forceFill(['voting_closed' => true])->syncOriginalAttribute('voting_closed');
    }

    /**
     * Milliseconds until voting closes by itself, or null when it is closed
     * or has no timer.
     */
    public function votingMsLeft(): ?int
    {
        if ($this->voting_closed || ! $this->voting_ends_at) {
            return null;
        }

        return max(0, $this->voting_ends_at->getTimestampMs() - now()->getTimestampMs());
    }

    /**
     * Every athlete in the vote with their votes, most votes first: the
     * athletes set up for the vote, with or without votes, plus any other name
     * still holding votes. Athletes level on votes share a rank and keep the
     * order they were set up in.
     *
     * @return list<array{key: string, name: string, position: string|null, votes: int, percent: int, rank: int}>
     */
    public function voteStandings(): array
    {
        $totals = $this->votes()->toBase()
            ->selectRaw('candidate_name, COUNT(*) as total')
            ->groupBy('candidate_name')
            ->pluck('total', 'candidate_name')
            ->map(fn (mixed $total) => (int) $total);

        $athletes = collect($this->voting_options ?? [])
            ->filter(fn (mixed $option) => is_array($option) && trim((string) ($option['name'] ?? '')) !== '')
            ->map(fn (array $option) => [
                'name' => trim($option['name']),
                'position' => trim((string) ($option['position'] ?? '')) ?: null,
            ])
            ->unique('name')
            ->values();

        $athletes = $athletes
            ->concat($totals->keys()->map(fn (mixed $name) => (string) $name)->diff($athletes->pluck('name'))->map(fn (string $name) => ['name' => $name, 'position' => null]))
            ->values();

        $votesCast = $totals->sum();

        $ranked = $athletes
            ->map(fn (array $athlete, int $order) => [...$athlete, 'votes' => $totals[$athlete['name']] ?? 0, 'order' => $order])
            ->sortBy([['votes', 'desc'], ['order', 'asc']])
            ->values();

        return $ranked->map(fn (array $athlete) => [
            'key' => substr(md5($athlete['name']), 0, 12),
            'name' => $athlete['name'],
            'position' => $athlete['position'],
            'votes' => $athlete['votes'],
            'percent' => $votesCast > 0 ? (int) round($athlete['votes'] / $votesCast * 100) : 0,
            'rank' => 1 + $ranked->where('votes', '>', $athlete['votes'])->count(),
        ])->all();
    }

    public function memberships()
    {
        return $this->hasMany(Membership::class);
    }

    public function sessions()
    {
        return $this->hasMany(EventSession::class);
    }

    public function pageViews(): HasMany
    {
        return $this->hasMany(EventPageView::class);
    }

    public function moderators()
    {
        return $this->belongsToMany(User::class, 'event_moderators')->withTimestamps();
    }

    public function hasModerator(User $user): bool
    {
        return $this->moderators()->where('user_id', $user->id)->exists();
    }

    public function activityLog()
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function quizQuestions()
    {
        return $this->hasMany(QuizQuestion::class);
    }

    public function quizRounds()
    {
        return $this->hasMany(QuizRound::class);
    }

    public function quizAnswers()
    {
        return $this->hasMany(QuizAnswer::class);
    }

    public function activeQuizRound(): ?QuizRound
    {
        return $this->quizRounds()->where('status', 'active')->latest()->first();
    }

    public function fanClashMatchups(): HasMany
    {
        return $this->hasMany(FanClashMatchup::class);
    }

    public function fanClashRounds(): HasMany
    {
        return $this->hasMany(FanClashRound::class);
    }

    public function fanClashParticipants(): HasMany
    {
        return $this->hasMany(FanClashParticipant::class);
    }

    public function activeFanClashRound(): ?FanClashRound
    {
        return $this->fanClashRounds()->where('status', 'active')->latest()->first();
    }

    public function fanClashScreen(): HasOne
    {
        return $this->hasOne(FanClashScreen::class);
    }

    /**
     * Fan Clash's vidiwall settings and show, created with the defaults the
     * first time they are needed.
     */
    public function fanClashShow(): FanClashScreen
    {
        $screen = $this->fanClashScreen ?? $this->fanClashScreen()->createOrFirst([]);
        $screen->setRelation('event', $this);
        $this->setRelation('fanClashScreen', $screen);

        return $screen;
    }

    public function surveyQuestions(): HasMany
    {
        return $this->hasMany(SurveyQuestion::class)->orderBy('position')->orderBy('id');
    }

    public function surveyResponses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function cartoonSponsors(): HasMany
    {
        return $this->hasMany(CartoonSponsor::class);
    }

    public function cartoons(): HasMany
    {
        return $this->hasMany(Cartoon::class);
    }

    public function cartoonRefusals(): HasMany
    {
        return $this->hasMany(CartoonRefusal::class);
    }

    /**
     * Why guests can't send a cartoon photo to this event right now, or null.
     * Server-wide switches and caps come first, then the event's own.
     */
    public function cartoonClosedReason(): ?string
    {
        $config = $this->cartoonConfig();
        $guestCartoons = fn () => $this->cartoons()->guest();

        return match (true) {
            (bool) config('cartoon.paused') => 'paused',
            Cartoon::dailyLimitReached() => 'daily_limit',
            Cartoon::dailySpendLimitReached() => 'spend_limit',
            $guestCartoons()->counted()->count() >= $config['event_limit'] => 'event_limit',
            $guestCartoons()->counted()->where('created_at', '>=', now()->subHour())->count() >= $config['hourly_limit'] => 'hourly_limit',
            $guestCartoons()->whereIn('status', [Cartoon::STATUS_PENDING, Cartoon::STATUS_PROCESSING])->count() >= (int) config('cartoon.queue_limit') => 'queue_full',
            default => null,
        };
    }

    /**
     * The cartoon settings an event starts with.
     *
     * @return array{sports: list<string>, styles: list<string>, frame_enabled: bool, frame_color_source: string, frame_color: string, co_sponsor_enabled: bool, bubbles_enabled: bool, per_guest_limit: int, event_limit: int, hourly_limit: int, send_to_foto_queue: bool, consent_text_en: string, consent_text_de: string}
     */
    public static function cartoonConfigDefaults(): array
    {
        return [
            'sports' => array_keys(config('cartoon.sports')),
            'styles' => array_keys(config('cartoon.styles')),
            'frame_enabled' => true,
            'frame_color_source' => 'sponsor',
            'frame_color' => '#10222e',
            'co_sponsor_enabled' => true,
            'bubbles_enabled' => true,
            'per_guest_limit' => 3,
            'event_limit' => 300,
            'hourly_limit' => 100,
            'send_to_foto_queue' => false,
            'consent_text_en' => 'I agree that my photo is sent to an AI service to create my cartoon.',
            'consent_text_de' => 'Ich bin einverstanden, dass mein Foto zur Erstellung meines Cartoons an einen KI-Dienst gesendet wird.',
        ];
    }

    /**
     * The event's cartoon settings with defaults filled in. Sports and styles
     * keep only catalog keys and never end up empty.
     *
     * @return array{sports: list<string>, styles: list<string>, frame_enabled: bool, frame_color_source: string, frame_color: string, co_sponsor_enabled: bool, bubbles_enabled: bool, per_guest_limit: int, event_limit: int, hourly_limit: int, send_to_foto_queue: bool, consent_text_en: string, consent_text_de: string}
     */
    public function cartoonConfig(): array
    {
        $defaults = self::cartoonConfigDefaults();
        $config = array_merge($defaults, is_array($this->cartoon_config) ? $this->cartoon_config : []);

        foreach (['sports', 'styles'] as $list) {
            $known = array_values(array_intersect($defaults[$list], (array) $config[$list]));
            $config[$list] = $known === [] ? $defaults[$list] : $known;
        }

        $config['frame_color'] = $this->hexColorOr($config['frame_color'], $defaults['frame_color']);
        $config['per_guest_limit'] = max(1, (int) $config['per_guest_limit']);
        $config['event_limit'] = max(1, (int) ($config['event_limit'] ?: $defaults['event_limit']));
        $config['hourly_limit'] = max(1, (int) ($config['hourly_limit'] ?: $defaults['hourly_limit']));

        return $config;
    }

    /**
     * The frame colour of a cartoon whose main sponsor is `$sponsor`.
     */
    public function cartoonFrameColor(?CartoonSponsor $sponsor): string
    {
        $colors = $this->cartoonFrameColors($sponsor);

        return $colors[$this->cartoonConfig()['frame_color_source']] ?? $colors['sponsor'];
    }

    /**
     * The frame colour each colour source gives a cartoon whose main sponsor
     * is `$sponsor`, for the settings preview.
     *
     * @return array{sponsor: string, event: string, custom: string}
     */
    public function cartoonFrameColors(?CartoonSponsor $sponsor): array
    {
        $custom = $this->cartoonConfig()['frame_color'];
        $eventColor = $this->hexColorOr($this->primary_color, $custom);

        return [
            'sponsor' => $this->hexColorOr($sponsor?->brand_color, $eventColor),
            'event' => $eventColor,
            'custom' => $custom,
        ];
    }

    /**
     * Media-disk paths stored on the event row itself, including the ones
     * tucked inside the tile and vidiwall frame JSON configs.
     *
     * @return Collection<int, string>
     */
    public function mediaPaths(): Collection
    {
        $tileImages = collect(array_keys(self::landingModules()))
            ->map(fn (string $module) => $this->tileConfig($module)['image_path'] ?? null);

        return collect(self::MEDIA_COLUMNS)
            ->map(fn (string $column) => $this->getAttribute($column))
            ->push($this->frameConfig()['logo_path'])
            ->merge($tileImages)
            ->filter()
            ->unique()
            ->values();
    }

    /**
     * Every media-disk path owned by this event: its own files plus those of
     * its uploads, quiz questions, fan clash matchups/rounds and cartoons.
     *
     * @return Collection<int, string>
     */
    public function ownedMediaPaths(): Collection
    {
        return $this->mediaPaths()
            ->merge(FotoUpload::allMediaPaths($this->fotoUploads()->getQuery()))
            ->merge(ArchivedFotoUpload::allMediaPaths($this->archivedFotoUploads()->getQuery()))
            ->merge(QuizQuestion::allMediaPaths($this->quizQuestions()->getQuery()))
            ->merge(FanClashMatchup::allMediaPaths($this->fanClashMatchups()->getQuery()))
            ->merge(FanClashRound::allMediaPaths($this->fanClashRounds()->getQuery()))
            ->merge(CartoonSponsor::allMediaPaths($this->cartoonSponsors()->getQuery()))
            ->merge(Cartoon::allMediaPaths($this->cartoons()->getQuery()))
            ->unique()
            ->values();
    }

    /**
     * Remove every file this event owns from the media disk, then drop its
     * upload directory so stray thumbnails don't linger. Files a duplicated
     * event still points at are kept.
     */
    public function deleteMedia(): void
    {
        $disk = Storage::disk('media');
        $sharedPaths = self::allMediaPaths(self::withTrashed()->whereKeyNot($this->getKey()))->flip();

        $disk->delete($this->ownedMediaPaths()->reject(fn (string $path) => $sharedPaths->has($path))->values()->all());
        $disk->deleteDirectory("fotos/event-{$this->id}");
    }

    public function getGuestUrl(): string
    {
        return url("/e/{$this->slug}");
    }

    /**
     * The QR file keeps its name when the link changes, so the link versions the URL past browser caches.
     */
    public function getQrCodeUrlAttribute(): string
    {
        return $this->qr_code_path
            ? Storage::disk('media')->url($this->qr_code_path).'?v='.substr(md5($this->slug), 0, 8)
            : '';
    }

    public function getLogoUrlAttribute(): ?string
    {
        return $this->logo_path ? Storage::disk('media')->url($this->logo_path) : null;
    }

    public function getSponsorLogoUrlAttribute(): ?string
    {
        return $this->sponsor_logo_path ? Storage::disk('media')->url($this->sponsor_logo_path) : null;
    }

    public function getQuizEndSponsorLogoUrlAttribute(): ?string
    {
        return $this->quiz_end_sponsor_logo_path ? Storage::disk('media')->url($this->quiz_end_sponsor_logo_path) : null;
    }

    public function getBackgroundImageUrlAttribute(): ?string
    {
        return $this->background_image_path ? Storage::disk('media')->url($this->background_image_path) : null;
    }

    public function getVidiwallBackgroundUrlAttribute(): ?string
    {
        return $this->vidiwall_background_path ? Storage::disk('media')->url($this->vidiwall_background_path) : null;
    }

    /**
     * Shown behind the QR code on the vidiwall's QR screen; the event's background colour stands in without it.
     */
    public function getVidiwallQrBackgroundUrlAttribute(): ?string
    {
        return $this->vidiwall_qr_background_path ? Storage::disk('media')->url($this->vidiwall_qr_background_path) : null;
    }

    /**
     * The vidiwall QR screen's call to action, with defaults filled in. Colours are only ever hex values
     * because they are echoed into inline CSS.
     *
     * @return array{headline: string, small_text: string, text_color: string, panel: string, panel_color: string}
     */
    public function qrScreenCallToAction(): array
    {
        return [
            'headline' => (string) $this->vidiwall_qr_headline,
            'small_text' => (string) $this->vidiwall_qr_small_text,
            'text_color' => $this->hexColorOr($this->vidiwall_qr_text_color, '#ffffff'),
            'panel' => in_array($this->vidiwall_qr_panel, self::QR_SCREEN_PANELS, true) ? $this->vidiwall_qr_panel : 'none',
            'panel_color' => $this->hexColorOr($this->vidiwall_qr_panel_color, '#000000'),
        ];
    }

    /**
     * The Branding heading font, reduced to characters a font name needs because it is echoed into CSS.
     */
    public function headingFont(): string
    {
        return self::cleanFontName($this->font_heading) ?: 'Syne';
    }

    /**
     * The Branding body font, reduced to characters a font name needs because it is echoed into CSS.
     */
    public function bodyFont(): string
    {
        return self::cleanFontName($this->font_body) ?: 'DM Sans';
    }

    public static function isSystemFont(string $font): bool
    {
        return in_array(strtolower($font), array_map('strtolower', self::SYSTEM_FONTS), true);
    }

    /**
     * The Google Fonts stylesheet for the heading and body fonts, leaving out system fonts like Arial.
     * Null when both are system fonts.
     */
    public function googleFontsUrl(): ?string
    {
        $weights = [];
        foreach ([[$this->headingFont(), [700, 800]], [$this->bodyFont(), [300, 400, 500, 600]]] as [$font, $fontWeights]) {
            if (! self::isSystemFont($font)) {
                $weights[$font] = [...($weights[$font] ?? []), ...$fontWeights];
            }
        }

        if ($weights === []) {
            return null;
        }

        $families = [];
        foreach ($weights as $font => $fontWeights) {
            $fontWeights = array_unique($fontWeights);
            sort($fontWeights);
            $families[] = 'family='.urlencode($font).':wght@'.implode(';', $fontWeights);
        }

        return 'https://fonts.googleapis.com/css2?'.implode('&', $families).'&display=swap';
    }

    private static function cleanFontName(?string $font): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 \-]/', '', (string) $font)));
    }

    /**
     * Without a headline, small text or panel the QR screen shows the QR code alone.
     */
    public function hasQrScreenCallToAction(): bool
    {
        $cta = $this->qrScreenCallToAction();

        return $cta['headline'] !== '' || $cta['small_text'] !== '' || $cta['panel'] !== 'none';
    }

    /**
     * The sponsor artwork replaces the frame on the vidiwall when set.
     */
    public function hasVidiwallBackground(): bool
    {
        return ! empty($this->vidiwall_background_path);
    }

    public function generateQrCode(): string
    {
        $filename = "qrcodes/event-{$this->id}.svg";
        $url = $this->getGuestUrl();

        // Use Google Charts QR API - no server-side rendering, no memory issues
        $apiUrl = 'https://api.qrserver.com/v1/create-qr-code/?'
            .http_build_query([
                'data' => $url,
                'size' => '400x400',
                'format' => 'svg',
                'ecc' => 'H',
                'margin' => '1',
            ]);

        $svg = file_get_contents($apiUrl);

        if ($svg === false || strlen($svg) < 100) {
            throw new \RuntimeException('Failed to fetch QR code from API');
        }

        Storage::disk('media')->put($filename, $svg);
        $this->update(['qr_code_path' => $filename]);

        return $filename;
    }

    public function getVotingOptionsAttribute($value)
    {
        if (is_array($value)) {
            return $value;
        }

        $decoded = json_decode($value, true);

        if (is_string($decoded)) {
            return json_decode($decoded, true) ?? [];
        }

        return $decoded ?? [];
    }

    public function getPendingFotosCount(): int
    {
        return $this->fotoUploads()->where('status', 'pending')->count();
    }

    /**
     * Uploads per moderation status, plus the archived ones, for the Foto Queue tabs. One query.
     *
     * @return array{pending: int, approved: int, rejected: int, archived: int}
     */
    public function fotoStatusCounts(): array
    {
        $totals = $this->fotoUploads()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->toBase()
            ->unionAll($this->archivedFotoUploads()->selectRaw("'archived' as status, COUNT(*) as total")->toBase())
            ->pluck('total', 'status');

        return [
            'pending' => (int) ($totals['pending'] ?? 0),
            'approved' => (int) ($totals['approved'] ?? 0),
            'rejected' => (int) ($totals['rejected'] ?? 0),
            'archived' => (int) ($totals['archived'] ?? 0),
        ];
    }

    /**
     * "Archive all": every upload in the Foto Queue moves to the archive with
     * its status, so the queue and the playlist start empty while the QR codes
     * stay the same. The vidiwall stops, but only when something is archived.
     * Uploads that arrive meanwhile stay in the queue.
     *
     * @return int how many uploads were archived
     */
    public function archiveFotoUploads(): int
    {
        return DB::transaction(function (): int {
            $this->lockFotoMoves();

            $lastId = $this->fotoUploads()->max('id');

            if ($lastId === null) {
                return 0;
            }

            $this->vidiwallPlayer?->setRelation('event', $this)->stop();

            $uploads = $this->fotoUploads()->where('id', '<=', $lastId);

            ArchivedFotoUpload::query()->insertUsing(
                [...ArchivedFotoUpload::COPIED_COLUMNS, 'archived_at'],
                (clone $uploads)->select(ArchivedFotoUpload::COPIED_COLUMNS)->selectRaw('? as archived_at', [now()])->toBase()
            );

            return $uploads->delete();
        });
    }

    /**
     * Puts archived uploads back into the Foto Queue with their status: the
     * whole archive, or only `$only`. Approved ones join the end of the
     * playlist in their old order, one archive run after the other.
     *
     * @return int how many uploads were restored
     */
    public function restoreArchivedFotoUploads(?ArchivedFotoUpload $only = null): int
    {
        return DB::transaction(function () use ($only): int {
            $this->lockFotoMoves();

            $archived = fn () => $this->archivedFotoUploads()->when($only, fn (Builder $query) => $query->whereKey($only->id));
            $columns = array_values(array_diff(ArchivedFotoUpload::COPIED_COLUMNS, ['display_order']));
            $restoredCount = 0;

            foreach ($archived()->toBase()->distinct()->orderBy('archived_at')->pluck('archived_at') as $archivedAt) {
                $run = $archived()->where('archived_at', $archivedAt);
                $playlistEnd = (int) $this->fotoUploads()->where('status', 'approved')->max('display_order') + 1;

                FotoUpload::query()->insertUsing(
                    [...$columns, 'display_order'],
                    (clone $run)->select($columns)->selectRaw('display_order + ? as display_order', [$playlistEnd])->toBase()
                );

                $restoredCount += $run->delete();
            }

            return $restoredCount;
        });
    }

    /**
     * A no-op write on the event row, taken first inside a transaction, so
     * archiving and restoring for one event run one after the other.
     */
    protected function lockFotoMoves(): void
    {
        static::query()->whereKey($this->id)->toBase()->update(['updated_at' => DB::raw('updated_at')]);
    }

    public function getVoteTallies(): array
    {
        return $this->votes()->selectRaw('candidate_name, candidate_slug, COUNT(*) as total')->groupBy('candidate_name', 'candidate_slug')->orderByDesc('total')->get()->toArray();
    }

    /**
     * The winner drawn most recently.
     */
    public function latestLotteryWinner(): ?LotteryEntry
    {
        return $this->lotteryEntries()->where('is_winner', true)->latest('won_at')->orderByDesc('winner_rank')->first();
    }

    /**
     * Draws one more winner from the entries that have not won yet; earlier
     * winners keep their places. With `$asRank`, the draw only goes ahead when
     * it would be that winner number, so a form sent twice draws once. Null
     * when there is no one left to draw or that number is already drawn.
     */
    public function drawLotteryWinner(?string $prize = null, ?int $asRank = null): ?LotteryEntry
    {
        return $this->withLotteryLock(function () use ($prize, $asRank): ?LotteryEntry {
            $rank = (int) $this->lotteryEntries()->where('is_winner', true)->max('winner_rank') + 1;
            $winner = $asRank === null || $asRank === $rank ? $this->pickLotteryEntry() : null;

            if (! $winner) {
                return null;
            }

            $winner->update([
                'is_winner' => true,
                'won_at' => now(),
                'winner_rank' => $rank,
                'prize' => $prize,
            ]);
            $this->syncLotteryDrawn();

            return $winner;
        });
    }

    /**
     * Draws a replacement for a winner, say one who did not claim the prize.
     * The new winner takes over the rank and prize and the old one goes back
     * into the draw as a regular entry. Null when there is no one left to draw.
     */
    public function redrawLotteryWinner(LotteryEntry $winner): ?LotteryEntry
    {
        return $this->withLotteryLock(function () use ($winner): ?LotteryEntry {
            $winner->refresh();
            $replacement = $winner->is_winner ? $this->pickLotteryEntry() : null;

            if (! $replacement) {
                return null;
            }

            $replacement->update([
                'is_winner' => true,
                'won_at' => now(),
                'winner_rank' => $winner->winner_rank,
                'prize' => $winner->prize,
            ]);
            $winner->update(self::NOT_A_WINNER);
            $this->syncLotteryDrawn();

            return $replacement;
        });
    }

    /**
     * Puts a winner back into the draw as a regular entry; the winners after
     * them move up a place.
     */
    public function releaseLotteryWinner(LotteryEntry $winner): void
    {
        $this->withLotteryLock(function () use ($winner): void {
            $winner->update(self::NOT_A_WINNER);
            $this->renumberLotteryWinners();
        });
    }

    public function resetLottery(): void
    {
        $this->lotteryEntries()->update(self::NOT_A_WINNER);
        $this->update(['lottery_drawn' => false, 'lottery_winner_id' => null]);
        $this->lotteryScreen?->setRelation('event', $this)->hide();
    }

    /**
     * Closes the gap a removed winner leaves, so winners stay numbered 1, 2, 3
     * in the order they were drawn.
     */
    public function renumberLotteryWinners(): void
    {
        $this->lotteryWinners()->get(['id', 'winner_rank'])->values()->each(function (LotteryEntry $winner, int $index): void {
            if ($winner->winner_rank !== $index + 1) {
                $winner->update(['winner_rank' => $index + 1]);
            }
        });

        $this->syncLotteryDrawn();
    }

    protected function syncLotteryDrawn(): void
    {
        $latest = $this->latestLotteryWinner();

        $this->update(['lottery_drawn' => $latest !== null, 'lottery_winner_id' => $latest?->id]);
    }

    /**
     * A random entry that has not won yet, picked with a cryptographically
     * secure random offset.
     */
    protected function pickLotteryEntry(): ?LotteryEntry
    {
        $pool = $this->lotteryEntries()->where('is_winner', false);
        $count = (clone $pool)->count();

        return $count ? $pool->orderBy('id')->skip(random_int(0, $count - 1))->first() : null;
    }

    /**
     * Runs a change to the winners one at a time per event, so two operators or
     * a double click cannot pick the same entry or hand out the same rank. The
     * lock is claimed with a write first, as SQLite has no row locks.
     *
     * @template TReturn
     *
     * @param  Closure(): TReturn  $change
     * @return TReturn
     */
    protected function withLotteryLock(Closure $change): mixed
    {
        return DB::transaction(function () use ($change): mixed {
            static::query()->whereKey($this->id)->toBase()->update(['lottery_drawn' => DB::raw('lottery_drawn')]);

            return $change();
        });
    }

    public function getQueuedFotosCount(): int
    {
        return $this->fotoUploads()->queuedForScreen()->count();
    }

    /**
     * Snapshot of the vidiwall for the moderation pages, which poll it to stay
     * in sync with the screen. `$fotoIds` are the cards currently rendered.
     *
     * @param  array<int, int>  $fotoIds
     * @return array{live: array<string, mixed>|null, queued: int, counts: array<string, int>, items: array<int, array<string, mixed>>}
     */
    public function screenQueueStatus(array $fotoIds = []): array
    {
        $player = $this->vidiwallPlayer;
        $live = $this->onScreenFoto();

        $items = $fotoIds === [] ? collect() : $this->fotoUploads()->whereIn('id', $fotoIds)->get()->each->setRelation('event', $this);

        return [
            'live' => $live ? [
                'id' => $live->id,
                'uploader' => $live->uploader_name ?? 'Anonymous',
                'is_video' => $live->isVideo(),
                'video_duration' => $live->video_duration ? round((float) $live->video_duration, 1) : null,
                'thumbnail_url' => $live->thumbnail_url,
                'state' => $player->state,
                'revision' => $player->revision,
                'screen_seconds' => $live->screenSeconds(),
                'slot_ms' => $live->screenSlotMs(),
                'elapsed_ms' => $player->elapsedMs(),
            ] : null,
            'player_state' => $player?->state ?? VidiwallPlayer::STATE_STOPPED,
            'queued' => $this->getQueuedFotosCount(),
            'counts' => $this->fotoStatusCounts(),
            'items' => $items->map(fn (FotoUpload $foto) => [
                'id' => $foto->id,
                'state' => $foto->screenState(),
                'shown_human' => $foto->displayed_at?->diffForHumans(),
                'shown_ms' => $foto->displayed_at?->getTimestampMs(),
            ])->values()->all(),
        ];
    }

    /**
     * The landing page modules in the order they are rendered, with their fallback icon.
     *
     * @return array<string, string>
     */
    public static function landingModules(): array
    {
        return [
            'fotobomb' => 'camera',
            'voting' => 'trophy',
            'lottery' => 'ticket',
            'membership' => 'crown',
            'quiz' => 'brain',
            'fanclash' => 'swords',
            'survey' => 'clipboard-list',
            'cartoon' => 'sparkles',
        ];
    }

    /**
     * Every landing module key in the order the admin set, followed by any module
     * missing from that order (new modules, old events) in the default order.
     *
     * @return list<string>
     */
    public function landingModuleOrder(): array
    {
        return self::completeLandingModuleOrder($this->landing_module_order);
    }

    /**
     * Turns a saved (or submitted) module order into a full one: unknown keys are
     * dropped and missing modules are appended in the default order.
     *
     * @return list<string>
     */
    public static function completeLandingModuleOrder(mixed $order): array
    {
        $modules = array_keys(self::landingModules());
        $known = array_filter(is_array($order) ? $order : [], fn (mixed $module): bool => in_array($module, $modules, true));

        return array_values(array_unique([...$known, ...$modules]));
    }

    /**
     * The landing page modules in the admin's order, with their fallback icon.
     *
     * @return array<string, string>
     */
    public function orderedLandingModules(): array
    {
        $icons = self::landingModules();
        $order = $this->landingModuleOrder();

        return array_combine($order, array_map(fn (string $module): string => $icons[$module], $order));
    }

    /**
     * Page-level styling knobs for the landing page, editable from the admin "Landing Design" tab.
     *
     * @return array<string, int|float|string|bool>
     */
    public static function landingDesignDefaults(): array
    {
        return [
            'logo_size' => 46,
            'logo_position' => 'inline',
            'wordmark_show' => true,
            'wordmark_size' => 17,
            'wordmark_spacing' => 22,
            'hero_title_size' => 18,
            'hero_sub_size' => 13,
            'hero_show' => true,
            'card_gap' => 14,
            'card_radius' => 18,
            'card_ratio' => 1.42,
            'card_columns' => 2,
            'page_padding' => 18,
            'section_spacing' => 22,
            'hashtag_show' => true,
            'hashtag_size' => 22,
            'footer_size' => 11,
            'watermark_opacity' => 5,
            'card_shadow' => 30,
            'bg_image_show' => true,
            'bg_fit' => 'cover',
            'bg_position' => 'center',
            'bg_overlay' => 45,
            'bg_blur' => 0,
            'guest_language' => 'switch',
        ];
    }

    /**
     * @return array<string, int|float|string|bool>
     */
    public function landingDesign(): array
    {
        $config = $this->landing_design ?? [];
        if (! is_array($config)) {
            $config = [];
        }

        return array_merge(self::landingDesignDefaults(), $config);
    }

    /**
     * The language the guest page is locked to, or null when guests can switch between EN and DE.
     */
    public function lockedGuestLanguage(): ?string
    {
        $language = $this->landingDesign()['guest_language'];

        return in_array($language, ['en', 'de'], true) ? $language : null;
    }

    /**
     * @return array<string, int|float|string|bool|null>
     */
    public static function tileConfigDefaults(): array
    {
        return [
            'label' => '',
            'sublabel' => '',
            'bg_color' => '',
            'image_path' => null,
            'link_url' => '',
            'link_external' => false,
            // Per-tile styling
            'logo_size' => 100,
            'logo_fit' => 'contain',
            'media_padding' => 14,
            'label_size' => 11,
            'sublabel_size' => 9,
            'text_color' => '',
            'show_rule' => true,
        ];
    }

    public function tileConfig(string $module): array
    {
        $field = "tile_{$module}_config";
        $config = $this->$field ?? [];
        if (! is_array($config)) {
            $config = [];
        }

        return array_merge(self::tileConfigDefaults(), $config);
    }

    public function getTileImageUrl(string $module): ?string
    {
        $config = $this->tileConfig($module);

        return ! empty($config['image_path'])
            ? Storage::disk('media')->url($config['image_path'])
            : null;
    }

    /**
     * @return array{enabled: bool, frame_color: string, text_color: string, top_text: string, bottom_text: string, side_text: string, logo_path: ?string}
     */
    public function frameConfig(): array
    {
        $defaults = [
            'enabled' => false,
            'frame_color' => '',
            'text_color' => '#ffffff',
            'top_text' => '',
            'bottom_text' => '',
            'side_text' => '',
            'logo_path' => null,
        ];
        $config = $this->vidiwall_frame_config ?? [];
        if (! is_array($config)) {
            $config = [];
        }

        return array_merge($defaults, $config);
    }

    public function getFrameLogoUrlAttribute(): ?string
    {
        $config = $this->frameConfig();

        return ! empty($config['logo_path'])
            ? Storage::disk('media')->url($config['logo_path'])
            : null;
    }

    public function isLightColor(?string $hex): bool
    {
        $hex = ltrim((string) $hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return false;
        }

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return ((($r * 299) + ($g * 587) + ($b * 114)) / 1000) > 150;
    }

    private function hexColorOr(?string $value, string $fallback): string
    {
        return preg_match('/^#(?:[0-9a-fA-F]{3}){1,2}$/', (string) $value) ? $value : $fallback;
    }

    /**
     * The Fan Clash screens' own background, so a module run by another sponsor can leave the event colours.
     */
    public function fanClashBackgroundColor(): string
    {
        return $this->hexColorOr($this->fanclash_bg_color, $this->hexColorOr($this->secondary_color, '#0A0A18'));
    }

    /**
     * The Fan Clash highlight, for buttons and the first side's default colour.
     */
    public function fanClashAccentColor(): string
    {
        return $this->hexColorOr($this->fanclash_accent_color, $this->hexColorOr($this->primary_color, '#FF3D00'));
    }

    public function readableInk(?string $hex, string $light = '#111827', string $dark = '#ffffff'): string
    {
        return $this->isLightColor($hex) ? $light : $dark;
    }

    public function hasLightBackground(): bool
    {
        return $this->isLightColor($this->secondary_color);
    }
}
