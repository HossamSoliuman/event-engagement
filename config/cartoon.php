<?php

/*
|--------------------------------------------------------------------------
| AI Cartoon catalog
|--------------------------------------------------------------------------
|
| The image model call, the art styles, the logo placements and the sport
| scenes the cartoon module picks from. These are prompt assets: change one
| only after a test run shows the model still keeps faces and logos right.
| Admins choose which sports and styles an event uses.
|
*/

return [

    'endpoint' => 'https://api.openai.com/v1/images/edits',

    'model' => env('CARTOON_MODEL', 'gpt-image-2.6-sunburst'),

    'size' => '1024x1536',

    'quality' => env('CARTOON_QUALITY', 'high'),

    /** Seconds one image call may take before it counts as failed. */
    'timeout' => 420,

    /** Image calls in flight at once, across every generator run. */
    'concurrency' => (int) env('CARTOON_CONCURRENCY', 3),

    /** Seconds after which a cartoon still marked as processing counts as stuck. */
    'claim_timeout' => 600,

    /** Image calls one cartoon gets before it ends as failed. */
    'max_attempts' => 2,

    /** Seconds a generator run keeps claiming new cartoons; calls already sent still finish. */
    'runtime' => 240,

    /** Seconds the generator waits before new calls after OpenAI answers 429 without a hint. */
    'rate_limit_backoff' => 30,

    /** Generate right after the guest's request instead of on the scheduler (hosts without cron). */
    'run_after_response' => (bool) env('CARTOON_RUN_AFTER_RESPONSE', false),

    /** Days after an event ends before guest selfies and raw AI images are deleted; framed cartoons stay. */
    'retention_days' => (int) env('CARTOON_RETENTION_DAYS', 7),

    /** USD per million output tokens, for the spend estimate in the admin. Empty shows tokens only. */
    'output_token_price' => env('CARTOON_OUTPUT_TOKEN_PRICE'),

    /*
    |--------------------------------------------------------------------------
    | Usage limits
    |--------------------------------------------------------------------------
    |
    | Every cartoon is a paid image call. These caps hold no matter who the
    | guest is; the per-event cap and hourly cap live in each event's settings.
    |
    */

    /** Stops every upload and every drawing at once, on all events. */
    'paused' => (bool) env('CARTOON_PAUSED', false),

    /** Most cartoons a day across all events, admin tests included. 0 for no cap. */
    'daily_limit' => (int) env('CARTOON_DAILY_LIMIT', 500),

    /** USD a day after which uploads stop. Needs output_token_price; empty for no cap. */
    'daily_spend_limit' => env('CARTOON_DAILY_SPEND_LIMIT'),

    /** Guest cartoons waiting per event before new uploads have to wait. */
    'queue_limit' => (int) env('CARTOON_QUEUE_LIMIT', 20),

    /** Hours the upload pass in a loaded guest page stays valid. */
    'upload_pass_hours' => 24,

    /** Seconds a guest page has to be open before an upload can come from it. */
    'min_seconds_on_page' => 3,

    /** Shortest photo edge, in pixels, worth a paid call. */
    'min_photo_edge' => 300,

    /** Bits (of 64) two photo fingerprints may differ by and still count as the same photo. */
    'duplicate_distance' => 3,

    /** Photos the safety filter refuses before that guest can't upload any more. */
    'refused_limit' => 3,

    /** Share of the event cap at which admins get an email. */
    'alert_share' => 0.8,

    /** Days refused-upload records are kept. */
    'refusal_retention_days' => 30,

    'sports' => [
        'alpine' => 'Alpine ski racing',
        'biathlon' => 'Biathlon',
    ],

    'styles' => [
        'caricature' => [
            'name' => 'Caricature',
            'prompt' => 'a classic big-head caricature, hand-drawn with bold ink lines and rich watercolour shading',
        ],
        'comic' => [
            'name' => 'Comic',
            'prompt' => 'a dynamic comic book panel with bold black inks, halftone dots, strong action lines and vivid colours',
        ],
        '3d' => [
            'name' => '3D animated',
            'prompt' => 'a polished 3D animated family film still with soft cinematic lighting and slightly exaggerated proportions',
        ],
        'retro_poster' => [
            'name' => 'Retro poster',
            'prompt' => 'a stylish retro 1970s ski poster with flat bold colour shapes, a warm limited palette and subtle print grain',
        ],
        'watercolour' => [
            'name' => 'Watercolour',
            'prompt' => 'an elegant loose watercolour illustration with soft washes, ink details and lots of light',
        ],
        'anime' => [
            'name' => 'Anime',
            'prompt' => 'a beautiful modern anime illustration with clean line art, expressive eyes and soft cel shading',
        ],
        'claymation' => [
            'name' => 'Claymation',
            'prompt' => 'a charming claymation stop-motion scene where everything looks hand-sculpted from plasticine, with visible fingerprint texture',
        ],
        'art_deco' => [
            'name' => 'Art deco',
            'prompt' => 'a vintage art deco travel poster with elegant geometric shapes, gold and deep blue tones and a sunburst sky',
        ],
        'pop_art' => [
            'name' => 'Pop art',
            'prompt' => 'bold pop art with thick black outlines, flat punchy colours and big halftone dots',
        ],
        'paper_cut' => [
            'name' => 'Paper cut',
            'prompt' => 'a layered paper cut-out collage with visible paper textures, soft drop shadows and crisp shapes',
        ],
        'storybook' => [
            'name' => 'Storybook',
            'prompt' => 'a rich storybook gouache painting with warm light, painterly brush strokes and a cosy magical feel',
        ],
        'flat_vector' => [
            'name' => 'Flat vector',
            'prompt' => 'a modern flat vector illustration with clean geometric shapes, smooth gradients and a fresh bright palette',
        ],
    ],

    /*
     * Where the AI draws the main sponsor's logo. Only placements a test run
     * showed the model reproduces faithfully are offered.
     */
    'placements' => [
        'bib' => [
            'name' => 'Race bib',
            'prompt' => 'every race bib',
        ],
        'course_banners' => [
            'name' => 'Course-side banners',
            'prompt' => 'the course-side safety banners along the fence',
        ],
        'range_banner' => [
            'name' => 'Shooting range banner',
            'prompt' => 'the large banner behind the shooting range',
        ],
        'finish_arch' => [
            'name' => 'Finish arch',
            'prompt' => 'the finish line arch',
        ],
        'finish_banner' => [
            'name' => 'Finish area banner',
            'prompt' => 'the finish area banner in the background',
        ],
        'start_gate' => [
            'name' => 'Start gate banner',
            'prompt' => 'the start gate banner',
        ],
        'podium' => [
            'name' => 'Podium backdrop',
            'prompt' => 'the backdrop wall behind the podium',
        ],
    ],

    /*
     * Scenes per sport. Each works for any number of people ("each of them"),
     * names the placements it can show and the speech bubbles that suit it.
     */
    'scenes' => [
        'alpine' => [
            'giant_slalom' => [
                'name' => 'Giant slalom',
                'action' => 'each of them as an alpine ski racer carving hard through red and blue giant slalom gates on a steep icy slope, snow spraying from the skis, in a sleek race suit and helmet with goggles pushed up so the face is visible',
                'placements' => ['bib', 'course_banners'],
                'bubbles' => ["Let's go!", 'Full gas!', 'Hold my poles!', 'Carve it up!', 'Faster, faster!'],
            ],
            'downhill_jump' => [
                'name' => 'Downhill jump',
                'action' => 'each of them as a downhill ski racer flying high off a big jump on a famous-looking alpine downhill course, crowds cheering along the fences, deep blue sky, in a race suit with the helmet visor up so the face is visible',
                'placements' => ['bib', 'course_banners'],
                'bubbles' => ['Woohoo!', 'Ready for take-off!', 'No brakes!', 'Look, no wings!', 'Flying high!'],
            ],
            'downhill_tuck' => [
                'name' => 'Downhill tuck',
                'action' => 'each of them as a downhill ski racer in a low aerodynamic tuck racing at full speed down an icy slope, goggles pushed up so the face is visible',
                'placements' => ['bib', 'course_banners'],
                'bubbles' => [],
            ],
            'podium' => [
                'name' => 'Winners podium',
                'action' => 'each of them as an alpine ski racer standing on the winners podium in the finish area, holding a big trophy and skis, confetti in the air, snowy peaks behind',
                'placements' => ['podium', 'bib'],
                'bubbles' => ['Gold!', 'Number one!', 'What a day!', 'Top of the world!', 'Simply the best!'],
            ],
            'finish_celebration' => [
                'name' => 'Finish celebration',
                'action' => 'each of them as an alpine ski racer in a race suit celebrating in the finish area with a raised glass of beer, skis stuck in the snow nearby',
                'placements' => ['finish_banner', 'finish_arch', 'bib'],
                'bubbles' => ['Prost!', 'Cheers!', 'Party time!', 'Well earned!', 'One more round!'],
            ],
            'race_start' => [
                'name' => 'Race start',
                'action' => 'each of them as an alpine ski racer posing proudly at the top of the race course before the start, skis on the shoulder, sunny panorama of snowy peaks behind',
                'placements' => ['start_gate', 'bib'],
                'bubbles' => ['Bring it on!', "Auf geht's!", 'Ready, set, snow!', 'Born to ski!', 'Game on!'],
            ],
        ],
        'biathlon' => [
            'prone_shooting' => [
                'name' => 'Prone shooting',
                'action' => 'each of them as a biathlete lying in the prone shooting position at the biathlon range, rifle aimed at the black targets, with snowy pine forest behind',
                'placements' => ['range_banner', 'bib'],
                'bubbles' => ['Bullseye!', 'On target!', 'Nailed it!', 'Steady...', 'Got it!'],
            ],
            'uphill_skate' => [
                'name' => 'Uphill skating',
                'action' => 'each of them as a biathlete skating powerfully uphill on cross-country skis with the rifle on the back, through a sunny snowy forest trail',
                'placements' => ['bib', 'course_banners'],
                'bubbles' => [],
            ],
            'standing_shooting' => [
                'name' => 'Standing shooting',
                'action' => 'each of them as a biathlete in the standing shooting position at the range, rifle at the shoulder, focused but smiling, the five targets in front, snow falling gently',
                'placements' => ['range_banner', 'bib'],
                'bubbles' => ['5 for 5!', 'Watch this!', 'No misses!', 'Locked in!', 'Easy shot!'],
            ],
            'finish_line' => [
                'name' => 'Finish line',
                'action' => 'each of them as a biathlete crossing the finish line with both arms raised in victory, rifle on the back, crowd cheering behind',
                'placements' => ['finish_arch', 'finish_banner', 'bib'],
                'bubbles' => [],
            ],
            'clean_shoot' => [
                'name' => 'Clean shoot',
                'action' => 'each of them as a biathlete at the shooting range giving a big thumbs up after a clean shoot, rifle on the back, targets all hit behind',
                'placements' => ['range_banner', 'bib'],
                'bubbles' => ['All clean!', 'Too easy!', 'Perfect score!', 'Sharp shooter!', 'No penalty loop!'],
            ],
        ],
    ],

];
