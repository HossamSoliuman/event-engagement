<?php

namespace App\Traits;

use App\Models\Cartoon;
use App\Models\CartoonSponsor;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;
use Intervention\Image\Image as InterventionImage;

/**
 * Puts a finished AI image into the event's sponsor frame: the art with
 * rounded corners on the frame colour, the main sponsor's logo card in the top
 * band and the co-sponsor's in the bottom band. With the frame off the AI
 * image is only re-encoded. Every cartoon also gets a small thumbnail.
 */
trait FramesCartoons
{
    private int $framePadding = 48;

    private int $frameTopBand = 230;

    private int $frameBottomBand = 170;

    private int $frameArtWidth = 1104;

    private int $frameArtHeight = 1656;

    private int $frameArtRadius = 34;

    private int $frameThumbnailWidth = 420;

    /**
     * Frames the cartoon's AI image and stores the framed JPEG and thumbnail,
     * replacing earlier ones. `$rawImage` is the AI image as a path or binary;
     * without it the stored raw image is read.
     */
    protected function frameCartoon(Cartoon $cartoon, ?string $rawImage = null): void
    {
        $this->raiseFrameMemoryLimit();

        $cartoon->loadMissing(['event', 'mainSponsor', 'coSponsor']);
        $event = $cartoon->event;
        $config = $event->cartoonConfig();
        $art = Image::make($rawImage ?? Storage::disk('media')->get($cartoon->raw_path));

        $framed = $config['frame_enabled'] ? $this->composeFrame($cartoon, $art) : $art;

        $directory = "cartoons/event-{$event->id}";
        $framedPath = "{$directory}/framed-".Str::uuid().'.jpg';
        $thumbnailPath = "{$directory}/thumb-".Str::uuid().'.jpg';

        Storage::disk('media')->put($framedPath, (string) $framed->encode('jpg', 90));

        $thumbnail = (clone $framed)->resize($this->frameThumbnailWidth, null, fn ($constraint) => $constraint->aspectRatio());
        Storage::disk('media')->put($thumbnailPath, (string) $thumbnail->encode('jpg', 80));

        $previous = array_filter([$cartoon->framed_path, $cartoon->thumbnail_path]);

        $cartoon->forceFill(['framed_path' => $framedPath, 'thumbnail_path' => $thumbnailPath])->save();

        Storage::disk('media')->delete($previous);
    }

    private function composeFrame(Cartoon $cartoon, InterventionImage $art): InterventionImage
    {
        $event = $cartoon->event;
        $color = $event->cartoonFrameColor($cartoon->mainSponsor);
        $width = $this->frameArtWidth + $this->framePadding * 2;
        $height = $this->frameTopBand + $this->frameArtHeight + $this->frameBottomBand;

        $canvas = Image::canvas($width, $height, $color);
        $canvas->insert((clone $art)->resize($this->frameArtWidth, $this->frameArtHeight), 'top-left', $this->framePadding, $this->frameTopBand);
        $this->roundFrameCorners($canvas->getCore(), $this->framePadding, $this->frameTopBand, $this->frameArtWidth, $this->frameArtHeight, $this->frameArtRadius, $color);

        $topLogo = $this->frameLogo($cartoon->mainSponsor) ?? $this->eventFrameLogo($cartoon);

        if ($topLogo) {
            $this->placeLogoCard($canvas, $topLogo, intdiv($this->frameTopBand, 2) + 4, 400, 120);
        }

        if ($event->cartoonConfig()['co_sponsor_enabled'] && ($coLogo = $this->frameLogo($cartoon->coSponsor))) {
            $this->placeLogoCard($canvas, $coLogo, $this->frameTopBand + $this->frameArtHeight + intdiv($this->frameBottomBand, 2), 300, 72);
        }

        return $canvas;
    }

    /**
     * A sponsor's processed logo with its card colour, or null without one.
     *
     * @return array{image: InterventionImage, card_color: string}|null
     */
    private function frameLogo(?CartoonSponsor $sponsor): ?array
    {
        $path = $sponsor?->processed_logo_path;

        if (! $path || ! Storage::disk('media')->exists($path)) {
            return null;
        }

        return ['image' => Image::make(Storage::disk('media')->get($path)), 'card_color' => $sponsor->card_color ?: '#ffffff'];
    }

    /**
     * The event logo stands in at the top when a cartoon has no main sponsor.
     *
     * @return array{image: InterventionImage, card_color: string}|null
     */
    private function eventFrameLogo(Cartoon $cartoon): ?array
    {
        $path = $cartoon->event->logo_path;

        if ($cartoon->main_sponsor_id !== null || ! $path || ! Storage::disk('media')->exists($path) || str_ends_with(strtolower($path), '.svg')) {
            return null;
        }

        try {
            return CartoonSponsor::prepareLogo(Storage::disk('media')->get($path));
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Draws a rounded card in the logo's own background colour, centred
     * horizontally at `$centreY`, with the logo fitted inside.
     *
     * @param  array{image: InterventionImage, card_color: string}  $logo
     */
    private function placeLogoCard(InterventionImage $canvas, array $logo, int $centreY, int $maxWidth, int $maxHeight): void
    {
        $image = $logo['image']->resize($maxWidth, $maxHeight, fn ($constraint) => $constraint->aspectRatio());
        $padX = 34;
        $padY = 22;
        $cardWidth = $image->width() + $padX * 2;
        $cardHeight = $image->height() + $padY * 2;
        $x1 = intdiv($canvas->width() - $cardWidth, 2);
        $y1 = $centreY - intdiv($cardHeight, 2);

        $this->fillRoundedRect($canvas->getCore(), $x1, $y1, $x1 + $cardWidth, $y1 + $cardHeight, 18, $logo['card_color']);
        $canvas->insert($image, 'top-left', $x1 + $padX, $y1 + $padY);
    }

    /**
     * @param  \GdImage  $gd
     */
    private function fillRoundedRect($gd, int $x1, int $y1, int $x2, int $y2, int $radius, string $hex): void
    {
        [$red, $green, $blue] = sscanf($hex, '#%02x%02x%02x');
        $color = imagecolorallocate($gd, $red, $green, $blue);

        imagefilledrectangle($gd, $x1 + $radius, $y1, $x2 - $radius, $y2, $color);
        imagefilledrectangle($gd, $x1, $y1 + $radius, $x2, $y2 - $radius, $color);

        foreach ([[$x1 + $radius, $y1 + $radius], [$x2 - $radius, $y1 + $radius], [$x1 + $radius, $y2 - $radius], [$x2 - $radius, $y2 - $radius]] as [$centreX, $centreY]) {
            imagefilledellipse($gd, $centreX, $centreY, $radius * 2, $radius * 2, $color);
        }
    }

    /**
     * Paints the pixels outside each rounded corner of the art in the frame colour.
     *
     * @param  \GdImage  $gd
     */
    private function roundFrameCorners($gd, int $x, int $y, int $width, int $height, int $radius, string $hex): void
    {
        [$red, $green, $blue] = sscanf($hex, '#%02x%02x%02x');
        $color = imagecolorallocate($gd, $red, $green, $blue);

        for ($dx = 0; $dx < $radius; $dx++) {
            for ($dy = 0; $dy < $radius; $dy++) {
                if (($radius - $dx - 0.5) ** 2 + ($radius - $dy - 0.5) ** 2 <= $radius ** 2) {
                    continue;
                }

                imagesetpixel($gd, $x + $dx, $y + $dy, $color);
                imagesetpixel($gd, $x + $width - 1 - $dx, $y + $dy, $color);
                imagesetpixel($gd, $x + $dx, $y + $height - 1 - $dy, $color);
                imagesetpixel($gd, $x + $width - 1 - $dx, $y + $height - 1 - $dy, $color);
            }
        }
    }

    /**
     * A framed cartoon holds several full-size images in memory at once.
     */
    private function raiseFrameMemoryLimit(): void
    {
        $limit = ini_get('memory_limit');

        if ($limit === '-1') {
            return;
        }

        $bytes = (int) $limit * match (strtolower(substr((string) $limit, -1))) {
            'g' => 1024 ** 3,
            'm' => 1024 ** 2,
            'k' => 1024,
            default => 1,
        };

        if ($bytes < 512 * 1024 ** 2) {
            ini_set('memory_limit', '512M');
        }
    }
}
