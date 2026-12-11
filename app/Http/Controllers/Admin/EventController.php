<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Event;
use App\Models\SiteSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    /** Allowed `background-position` keywords for the landing background image. */
    private const BACKGROUND_POSITIONS = ['center', 'top', 'bottom', 'left', 'right'];

    /** A #RGB or #RRGGBB colour, for values echoed into inline CSS. */
    private const HEX_COLOR = '/^#(?:[0-9a-fA-F]{3}){1,2}$/';

    /** Tabs of the event form, so saving returns the admin to the tab they were on. */
    private const FORM_TABS = ['details', 'branding', 'landing', 'vidiwall', 'modules'];

    public function index()
    {
        return view('admin.events.index');
    }

    public function create()
    {
        return view('admin.events.create');
    }

    public function store(Request $request)
    {
        $data = $this->validateEvent($request);
        $data['slug'] = ($data['slug'] ?? null) ?: Str::slug($data['name']).'-'.Str::lower(Str::random(4));
        $data = $this->handleUploads($request, $data, $event ?? null);
        $data['voting_options'] = $this->parseVotingOptions($request);

        $event = Event::create($data);
        try {
            $event->generateQrCode();
        } catch (\Exception $e) {
        }

        ActivityLog::record('event.created', ['name' => $event->name], $event->id);

        return redirect()->route('admin.events.show', $event)->with('success', 'Event created and QR generated!');
    }

    public function show(Event $event)
    {
        $event->loadCount([
            'fotoUploads',
            'archivedFotoUploads',
            'lotteryEntries',
            'votes',
            'memberships',
            'fotoUploads as pending_count' => fn ($q) => $q->where('status', 'pending'),
            'fotoUploads as approved_count' => fn ($q) => $q->where('status', 'approved'),
        ]);
        $tallies = $event->getVoteTallies();
        $onScreen = $event->onScreenFoto();
        $recentLog = $event->activityLog()->with('user')->latest()->limit(10)->get();

        return view('admin.events.show', compact('event', 'tallies', 'onScreen', 'recentLog'));
    }

    public function edit(Event $event)
    {
        return view('admin.events.edit', compact('event'));
    }

    /**
     * Renders the real guest landing page for the admin "Landing Design" tab.
     * Bypasses the is_active gate and page-view tracking so drafts can be styled.
     */
    public function preview(Event $event)
    {
        return view('guest.event', [
            'event' => $event,
            'guestSession' => null,
            'privacyUrl' => SiteSetting::privacyPolicyUrl(),
            'previewMode' => true,
        ]);
    }

    public function update(Request $request, Event $event)
    {
        $data = $this->validateEvent($request, $event);
        $data['is_active'] = $request->boolean('is_active');
        $data = $this->handleUploads($request, $data, $event ?? null);
        $data['voting_options'] = $this->parseVotingOptions($request);
        $linkChanged = isset($data['slug']) && $data['slug'] !== $event->slug;

        $event->update($data);
        if ($linkChanged) {
            try {
                $event->generateQrCode();
            } catch (\Exception $e) {
            }
        }
        ActivityLog::record('event.updated', ['name' => $event->name], $event->id);

        $tab = in_array($request->input('_tab'), self::FORM_TABS, true) ? $request->input('_tab') : 'details';

        return redirect()->route('admin.events.edit', $event)->withFragment($tab)->with('success', 'Event updated!');
    }

    /**
     * Puts a finished event in the archive, which also takes it offline.
     */
    public function archive(Event $event): RedirectResponse
    {
        $event->archive();

        return redirect()->route('admin.events.index')->with('success', 'Event archived.');
    }

    public function restore(Event $event): RedirectResponse
    {
        $event->unarchive();

        return redirect()->route('admin.events.show', $event)->with('success', 'Event restored.');
    }

    public function destroy(Request $request, Event $event)
    {
        $event->deleteMedia();

        $event->fotoUploads()->delete();
        $event->archivedFotoUploads()->delete();
        $event->lotteryEntries()->delete();
        $event->votes()->delete();
        $event->memberships()->delete();
        $event->sessions()->delete();
        $event->activityLog()->delete();

        $name = $event->name;

        $event->forceDelete();

        ActivityLog::record('event.deleted', ['name' => $name]);

        $show = $request->input('show') === 'archived' ? ['show' => 'archived'] : [];

        return redirect()->route('admin.events.index', $show)->with('success', 'Event deleted.');
    }

    public function generateQr(Event $event)
    {
        $event->generateQrCode();
        ActivityLog::record('event.qr_generated', [], $event->id);

        return back()->with('success', 'QR code regenerated!');
    }

    public function toggleModule(Request $request, Event $event)
    {
        $module = $request->validate(['module' => 'required|in:fotobomb,lottery,voting,membership,quiz,fanclash,survey,cartoon'])['module'];
        $field = "module_{$module}";
        $event->update([$field => ! $event->$field]);
        ActivityLog::record('event.module_toggled', ['module' => $module, 'enabled' => $event->fresh()->$field], $event->id);

        return response()->json(['enabled' => $event->fresh()->$field]);
    }

    public function duplicate(Event $event)
    {
        $new = $event->replicate();
        $new->name = $event->name.' (Copy)';
        $new->slug = Str::slug($event->name).'-'.Str::lower(Str::random(4));
        $new->is_active = false;
        $new->archived_at = null;
        $new->qr_code_path = null;
        $new->lottery_drawn = false;
        $new->lottery_winner_id = null;
        $new->voting_closed = false;
        $new->voting_ends_at = null;
        $new->save();
        try {
            $new->generateQrCode();
        } catch (\Exception $e) {
        }

        ActivityLog::record('event.copied', ['name' => $new->name], $new->id);

        return redirect()->route('admin.events.edit', $new)->with('success', 'Event copied. You are now editing the copy, which stays inactive until you switch it on.');
    }

    /**
     * Checks an event link while it is typed, with the same rules the save
     * applies, so a taken link shows before the form is sent.
     */
    public function checkLink(Request $request): JsonResponse
    {
        $slug = Str::slug((string) $request->query('slug'));
        $eventId = $request->integer('event');

        if ($slug === '') {
            return response()->json(['slug' => '', 'available' => false, 'message' => 'The event link cannot be empty.']);
        }

        if (strlen($slug) > 100) {
            return response()->json(['slug' => $slug, 'available' => false, 'message' => 'The event link can be at most 100 characters.']);
        }

        $owner = Event::withTrashed()->where('slug', $slug)->first();

        if ($owner && $owner->id !== $eventId) {
            $message = $owner->trashed()
                ? 'A deleted event still uses this link.'
                : 'Another event already uses this link: '.$owner->name.'.';

            return response()->json(['slug' => $slug, 'available' => false, 'message' => $message]);
        }

        $message = match (true) {
            $owner !== null => 'This is the current link.',
            $slug !== trim((string) $request->query('slug')) => 'This link is available and will be saved as '.$slug.'.',
            default => 'This link is available.',
        };

        return response()->json(['slug' => $slug, 'available' => true, 'message' => $message]);
    }

    // ── Private Helpers ───────────────────────────────────────────────────────

    private function validateEvent(Request $request, ?Event $event = null): array
    {
        if ($request->has('slug')) {
            $request->merge(['slug' => Str::slug((string) $request->input('slug'))]);
        }

        return $request->validate([
            'name' => 'required|string|max:255',
            'slug' => $event ? ['sometimes', 'required', 'string', 'max:100', Rule::unique('events', 'slug')->ignore($event->id)] : ['nullable', 'string', 'max:100', Rule::unique('events', 'slug')],
            'subtitle' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'primary_color' => 'nullable|string|max:7',
            'secondary_color' => 'nullable|string|max:7',
            'accent_color' => 'nullable|string|max:7',
            'fotobomb_title' => 'nullable|string|max:100',
            'lottery_title' => 'nullable|string|max:100',
            'voting_title' => 'nullable|string|max:100',
            'membership_title' => 'nullable|string|max:100',
            'quiz_title' => 'nullable|string|max:100',
            'fanclash_title' => 'nullable|string|max:100',
            'survey_title' => 'nullable|string|max:100',
            'cartoon_title' => 'nullable|string|max:100',
            'fotobomb_desc' => 'nullable|string|max:255',
            'lottery_desc' => 'nullable|string|max:255',
            'voting_desc' => 'nullable|string|max:255',
            'membership_desc' => 'nullable|string|max:255',
            'quiz_desc' => 'nullable|string|max:255',
            'fanclash_desc' => 'nullable|string|max:255',
            'fanclash_bg_color' => 'nullable|string|regex:'.self::HEX_COLOR,
            'fanclash_accent_color' => 'nullable|string|regex:'.self::HEX_COLOR,
            'survey_desc' => 'nullable|string|max:255',
            'cartoon_desc' => 'nullable|string|max:255',
            'vidiwall_overlay_text' => 'nullable|string|max:255',
            'vidiwall_photo_seconds' => 'sometimes|required|integer|min:1|max:60',
            'landing_style' => 'nullable|in:classic,clean',
            'landing_wordmark' => 'nullable|string|max:60',
            'landing_hero_title' => 'nullable|string|max:255',
            'landing_hero_sub' => 'nullable|string|max:255',
            'design' => 'nullable|array:'.implode(',', array_keys(Event::landingDesignDefaults())),
            'landing_module_order' => 'nullable|array',
            'landing_module_order.*' => 'distinct|in:'.implode(',', array_keys(Event::landingModules())),
            'frame_top_text' => 'nullable|string|max:100',
            'frame_bottom_text' => 'nullable|string|max:100',
            'frame_side_text' => 'nullable|string|max:100',
            'frame_color' => 'nullable|string|max:7',
            'frame_text_color' => 'nullable|string|max:7',
            'frame_logo' => 'nullable|image|max:2048',
            'vidiwall_background' => 'nullable|image|mimes:jpeg,jpg,png,webp',
            'vidiwall_qr_background' => 'nullable|image|mimes:jpeg,jpg,png,webp',
            'vidiwall_qr_headline' => 'nullable|string|max:80',
            'vidiwall_qr_small_text' => 'nullable|string|max:140',
            'vidiwall_qr_text_color' => 'nullable|string|regex:'.self::HEX_COLOR,
            'vidiwall_qr_panel' => 'sometimes|required|in:'.implode(',', Event::QR_SCREEN_PANELS),
            'vidiwall_qr_panel_color' => 'nullable|string|regex:'.self::HEX_COLOR,
            'privacy_policy_text' => 'nullable|string|max:2000',
            'privacy_policy_url' => 'nullable|url|max:500',
            'font_heading' => 'nullable|string|max:100',
            'font_body' => 'nullable|string|max:100',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date',
            'logo' => 'nullable|image|max:2048',
            'sponsor_logo' => 'nullable|image|max:2048',
            'background_image' => 'nullable|image|max:6144',
            // tile images
            'tile_fotobomb_image' => 'nullable|image|max:3072',
            'tile_voting_image' => 'nullable|image|max:3072',
            'tile_lottery_image' => 'nullable|image|max:3072',
            'tile_membership_image' => 'nullable|image|max:3072',
            'tile_quiz_image' => 'nullable|image|max:3072',
            'tile_fanclash_image' => 'nullable|image|max:3072',
            'tile_survey_image' => 'nullable|image|max:3072',
            'tile_cartoon_image' => 'nullable|image|max:3072',
        ], [
            'slug.required' => 'The event link cannot be empty.',
            'slug.unique' => 'Another event already uses this link.',
            'fanclash_bg_color.regex' => 'The Fan Clash background must be a hex colour like #E30613.',
            'fanclash_accent_color.regex' => 'The Fan Clash highlight must be a hex colour like #FFFFFF.',
            'vidiwall_qr_text_color.regex' => 'The QR screen text colour must be a hex colour like #FFFFFF.',
            'vidiwall_qr_panel_color.regex' => 'The QR screen panel colour must be a hex colour like #000000.',
            'vidiwall_qr_panel.in' => 'Choose none, solid or glass for the QR screen panel.',
            'landing_module_order.*.in' => 'The module order contains an unknown module.',
            'landing_module_order.*.distinct' => 'Each module can appear only once in the module order.',
        ], [
            'vidiwall_qr_headline' => 'QR screen headline',
            'vidiwall_qr_small_text' => 'QR screen small text',
            'vidiwall_qr_panel' => 'QR screen panel',
        ]);
    }

    private function handleUploads(Request $request, array $data, ?Event $event = null): array
    {
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('logos', 'media');
        }
        if ($request->hasFile('sponsor_logo')) {
            $data['sponsor_logo_path'] = $request->file('sponsor_logo')->store('logos', 'media');
        }
        if ($request->hasFile('background_image')) {
            $data['background_image_path'] = $request->file('background_image')->store('backgrounds', 'media');
        } elseif ($request->input('clear_background_image')) {
            $data['background_image_path'] = null;
        }

        // Vidiwall sponsor frame config
        $existingFrame = isset($event) ? $event->frameConfig() : [];
        $frame = [
            'enabled' => true,
            'frame_color' => $request->input('frame_color', $existingFrame['frame_color'] ?? ''),
            'text_color' => $request->input('frame_text_color', $existingFrame['text_color'] ?? '#ffffff'),
            'top_text' => $request->input('frame_top_text', $existingFrame['top_text'] ?? ''),
            'bottom_text' => $request->input('frame_bottom_text', $existingFrame['bottom_text'] ?? ''),
            'side_text' => $request->input('frame_side_text', $existingFrame['side_text'] ?? ''),
            'logo_path' => $existingFrame['logo_path'] ?? null,
        ];
        if ($request->hasFile('frame_logo')) {
            $frame['logo_path'] = $request->file('frame_logo')->store('frames', 'media');
        }
        if ($request->input('frame_clear_logo')) {
            $frame['logo_path'] = null;
        }
        unset($data['frame_top_text'], $data['frame_bottom_text'], $data['frame_side_text'], $data['frame_color'], $data['frame_text_color'], $data['frame_logo']);
        $data['vidiwall_frame_config'] = $frame;

        // Vidiwall sponsor background (replaces the frame on the wall)
        if ($request->hasFile('vidiwall_background')) {
            $data['vidiwall_background_path'] = $request->file('vidiwall_background')->store('vidiwall-backgrounds', 'media');
        } elseif ($request->input('clear_vidiwall_background')) {
            $data['vidiwall_background_path'] = null;
        }
        unset($data['vidiwall_background']);

        // Vidiwall QR screen background (behind the QR code when the operator shows it)
        if ($request->hasFile('vidiwall_qr_background')) {
            $data['vidiwall_qr_background_path'] = $request->file('vidiwall_qr_background')->store('vidiwall-backgrounds', 'media');
        } elseif ($request->input('clear_vidiwall_qr_background')) {
            $data['vidiwall_qr_background_path'] = null;
        }
        unset($data['vidiwall_qr_background']);

        // Landing page design (sizes, spacing) — see the "Landing Design" admin tab
        unset($data['design']);
        $data['landing_design'] = $this->buildLandingDesign($request, $event);

        // Build per-tile configs
        foreach (array_keys(Event::landingModules()) as $mod) {
            $field = "tile_{$mod}_config";
            $existing = (isset($event) ? ($event->$field ?? []) : []);
            $config = [
                'label' => $request->input("tile_{$mod}_label", $existing['label'] ?? ''),
                'sublabel' => $request->input("tile_{$mod}_sublabel", $existing['sublabel'] ?? ''),
                'bg_color' => $request->input("tile_{$mod}_bg_color", $existing['bg_color'] ?? ''),
                'link_url' => $request->input("tile_{$mod}_link_url", $existing['link_url'] ?? ''),
                'link_external' => $request->boolean("tile_{$mod}_link_external"),
                'image_path' => $existing['image_path'] ?? null,
                'logo_size' => $this->clamp($request->input("tile_{$mod}_logo_size", $existing['logo_size'] ?? 100), 20, 200),
                'logo_fit' => in_array($request->input("tile_{$mod}_logo_fit"), ['contain', 'cover'], true)
                    ? $request->input("tile_{$mod}_logo_fit")
                    : ($existing['logo_fit'] ?? 'contain'),
                'media_padding' => $this->clamp($request->input("tile_{$mod}_media_padding", $existing['media_padding'] ?? 14), 0, 40),
                'label_size' => $this->clamp($request->input("tile_{$mod}_label_size", $existing['label_size'] ?? 11), 7, 22),
                'sublabel_size' => $this->clamp($request->input("tile_{$mod}_sublabel_size", $existing['sublabel_size'] ?? 9), 6, 18),
                'text_color' => $this->hexOrEmpty($request->input("tile_{$mod}_text_color", $existing['text_color'] ?? '')),
                'show_rule' => $request->boolean("tile_{$mod}_show_rule"),
            ];
            if ($request->hasFile("tile_{$mod}_image")) {
                $config['image_path'] = $request->file("tile_{$mod}_image")->store("tiles/{$mod}", 'media');
            }
            // Allow clearing the image
            if ($request->input("tile_{$mod}_clear_image")) {
                $config['image_path'] = null;
            }
            $data[$field] = $config;
        }

        // Extra custom fields for lottery
        $lotteryFields = [];
        foreach ($request->input('lottery_field_label', []) as $i => $label) {
            if (empty(trim($label))) {
                continue;
            }
            $lotteryFields[] = [
                'label' => trim($label),
                'type' => $request->input("lottery_field_type.$i", 'text'),
                'required' => (bool) $request->input("lottery_field_required.$i", false),
            ];
        }
        $data['lottery_extra_fields'] = $lotteryFields ?: null;

        // Extra custom fields for membership
        $memberFields = [];
        foreach ($request->input('membership_field_label', []) as $i => $label) {
            if (empty(trim($label))) {
                continue;
            }
            $memberFields[] = [
                'label' => trim($label),
                'type' => $request->input("membership_field_type.$i", 'text'),
                'required' => (bool) $request->input("membership_field_required.$i", false),
            ];
        }
        $data['membership_extra_fields'] = $memberFields ?: null;

        return $data;
    }

    /**
     * Clamp a user supplied numeric design value so it can never break the layout.
     */
    private function clamp(mixed $value, float $min, float $max): float
    {
        $number = is_numeric($value) ? (float) $value : $min;

        return round(max($min, min($max, $number)), 2);
    }

    /**
     * Only let through valid hex colours — these values are echoed into inline CSS.
     */
    private function hexOrEmpty(mixed $value): string
    {
        $value = trim((string) $value);

        return preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/', $value) ? $value : '';
    }

    /**
     * @return array<string, int|float|string|bool>
     */
    private function buildLandingDesign(Request $request, ?Event $event = null): array
    {
        $existing = isset($event) ? $event->landingDesign() : Event::landingDesignDefaults();
        $input = $request->input('design', []);
        if (! is_array($input)) {
            $input = [];
        }

        // Checkboxes are absent from the payload when unticked, so only trust them
        // when the design form was actually submitted.
        $submitted = $request->has('design');
        $flag = function (string $key) use ($input, $existing, $submitted): bool {
            return $submitted ? ! empty($input[$key]) : (bool) ($existing[$key] ?? true);
        };
        $number = function (string $key, float $min, float $max) use ($input, $existing) {
            return $this->clamp($input[$key] ?? ($existing[$key] ?? null), $min, $max);
        };

        return [
            'logo_size' => $number('logo_size', 16, 160),
            'logo_position' => in_array($input['logo_position'] ?? null, ['inline', 'stacked'], true)
                ? $input['logo_position']
                : ($existing['logo_position'] ?? 'inline'),
            'wordmark_show' => $flag('wordmark_show'),
            'wordmark_size' => $number('wordmark_size', 9, 40),
            'wordmark_spacing' => $number('wordmark_spacing', 0, 60),
            'hero_show' => $flag('hero_show'),
            'hero_title_size' => $number('hero_title_size', 11, 40),
            'hero_sub_size' => $number('hero_sub_size', 9, 28),
            'card_gap' => $number('card_gap', 0, 40),
            'card_radius' => $number('card_radius', 0, 40),
            'card_ratio' => $number('card_ratio', 0.7, 2.4),
            'card_columns' => $number('card_columns', 1, 3),
            'page_padding' => $number('page_padding', 0, 48),
            'section_spacing' => $number('section_spacing', 4, 60),
            'hashtag_show' => $flag('hashtag_show'),
            'hashtag_size' => $number('hashtag_size', 10, 48),
            'footer_size' => $number('footer_size', 8, 18),
            'watermark_opacity' => $number('watermark_opacity', 0, 40),
            'card_shadow' => $number('card_shadow', 0, 60),
            'bg_image_show' => $flag('bg_image_show'),
            'bg_fit' => in_array($input['bg_fit'] ?? null, ['cover', 'contain', 'auto'], true)
                ? $input['bg_fit']
                : ($existing['bg_fit'] ?? 'cover'),
            'bg_position' => in_array($input['bg_position'] ?? null, self::BACKGROUND_POSITIONS, true)
                ? $input['bg_position']
                : ($existing['bg_position'] ?? 'center'),
            'bg_overlay' => $number('bg_overlay', 0, 90),
            'bg_blur' => $number('bg_blur', 0, 24),
            'guest_language' => in_array($input['guest_language'] ?? null, Event::GUEST_LANGUAGES, true)
                ? $input['guest_language']
                : ($existing['guest_language'] ?? 'switch'),
        ];
    }

    private function parseVotingOptions(Request $request): string
    {
        $names = $request->input('candidate_names', []);
        $positions = $request->input('candidate_positions', []);
        $options = [];
        foreach ($names as $i => $name) {
            if (empty(trim($name))) {
                continue;
            }
            $options[] = [
                'name' => trim($name),
                'slug' => Str::slug($name),
                'position' => $positions[$i] ?? null,
                'image' => null,
            ];
        }

        return json_encode($options ?: []);
    }
}
