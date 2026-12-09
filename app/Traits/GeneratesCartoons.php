<?php

namespace App\Traits;

use App\Models\Cartoon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Pool;
use GuzzleHttp\Psr7\MultipartStream;
use GuzzleHttp\Psr7\Request;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Psr\Http\Message\ResponseInterface;

/**
 * Turns pending cartoons into images: claims them a few at a time across every
 * running generator, sends each photo (and the main sponsor's logo) to the
 * OpenAI image edit endpoint in parallel, then stores and frames the answers.
 * A failed call is tried once more; refusals and repeated failures end as
 * failed. Classes using it also use StagesMediaFiles and FramesCartoons.
 */
trait GeneratesCartoons
{
    /** @var array{done: int, failed: int, retried: int} */
    private array $cartoonTally = ['done' => 0, 'failed' => 0, 'retried' => 0];

    /** @var (callable(string): void)|null */
    private $cartoonReporter = null;

    /** Set when the generator should claim nothing more; calls already sent still finish. */
    protected bool $stopClaimingCartoons = false;

    /**
     * Generates until nothing is pending or the runtime budget is used up.
     * Calls already sent when the budget runs out still finish.
     *
     * @param  (callable(string): void)|null  $report  receives a line per finished cartoon
     * @return array{done: int, failed: int, retried: int}
     */
    protected function generatePendingCartoons(?callable $report = null): array
    {
        $this->cartoonReporter = $report;
        $startedAt = microtime(true);
        $budget = (int) config('cartoon.runtime');

        $this->releaseStuckCartoons();

        while (! $this->stopClaimingCartoons && microtime(true) - $startedAt < $budget) {
            if (! Cartoon::query()->claimable()->exists()) {
                break;
            }

            if ($wait = $this->cartoonRateLimitWait()) {
                if (microtime(true) - $startedAt + $wait >= $budget) {
                    break;
                }

                sleep($wait);
            }

            if ($this->runCartoonPool($startedAt, $budget) === 0 && ! $this->cartoonRateLimitWait()) {
                break;
            }
        }

        return $this->cartoonTally;
    }

    /**
     * Puts cartoons whose generator died back in line, or ends them as failed
     * once they used their attempts.
     */
    protected function releaseStuckCartoons(): void
    {
        $stuck = Cartoon::query()
            ->where('status', Cartoon::STATUS_PROCESSING)
            ->where('claimed_at', '<', now()->subSeconds((int) config('cartoon.claim_timeout')));

        (clone $stuck)->where('attempts', '>=', (int) config('cartoon.max_attempts'))->update([
            'status' => Cartoon::STATUS_FAILED,
            'error' => 'Generation timed out.',
            'finished_at' => now(),
        ]);

        $stuck->update(['status' => Cartoon::STATUS_PENDING, 'claimed_at' => null]);
    }

    /**
     * Sends cartoons through one Guzzle pool, claiming the next one whenever a
     * slot frees up. Returns how many calls it sent.
     */
    private function runCartoonPool(float $startedAt, int $budget): int
    {
        $client = new Client(['timeout' => (int) config('cartoon.timeout')]);
        $claimed = [];
        $sent = 0;

        $requests = function () use (&$claimed, &$sent, $startedAt, $budget) {
            while (! $this->stopClaimingCartoons && microtime(true) - $startedAt < $budget && ! $this->cartoonRateLimitWait()) {
                $cartoon = $this->claimNextCartoon();

                if ($cartoon === null) {
                    return;
                }

                try {
                    $request = $this->cartoonRequest($cartoon);
                } catch (\Throwable $exception) {
                    $this->failCartoon($cartoon, 'Could not prepare the photo: '.$exception->getMessage());

                    continue;
                }

                $claimed[$cartoon->id] = $cartoon;
                $sent++;

                yield $cartoon->id => $request;
            }
        };

        $pool = new Pool($client, $requests(), [
            'concurrency' => max(1, (int) config('cartoon.concurrency')),
            'fulfilled' => function (ResponseInterface $response, int $id) use (&$claimed) {
                $this->storeCartoonImage($claimed[$id], $response);
                unset($claimed[$id]);
            },
            'rejected' => function (mixed $reason, int $id) use (&$claimed) {
                $this->handleCartoonError($claimed[$id], $reason);
                unset($claimed[$id]);
            },
        ]);

        $pool->promise()->wait();

        return $sent;
    }

    /**
     * Claims the oldest claimable cartoon (admin tests first) when fewer than the
     * configured number are in flight across every generator run.
     */
    private function claimNextCartoon(): ?Cartoon
    {
        try {
            return Cache::lock('cartoons:claim', 15)->block(15, function (): ?Cartoon {
                $inFlight = Cartoon::query()->where('status', Cartoon::STATUS_PROCESSING)->count();

                if ($inFlight >= max(1, (int) config('cartoon.concurrency'))) {
                    return null;
                }

                $next = Cartoon::query()
                    ->claimable()
                    ->orderByDesc('is_test')
                    ->orderBy('id')
                    ->first();

                if ($next === null) {
                    return null;
                }

                $claimed = Cartoon::query()->whereKey($next->id)->where('status', Cartoon::STATUS_PENDING)->update([
                    'status' => Cartoon::STATUS_PROCESSING,
                    'claimed_at' => now(),
                    'attempts' => $next->attempts + 1,
                ]);

                return $claimed ? $next->refresh() : null;
            });
        } catch (LockTimeoutException) {
            return null;
        }
    }

    /**
     * The multipart image edit call: the guest photo first, then the main
     * sponsor's processed logo when the AI draws it into the scene.
     */
    private function cartoonRequest(Cartoon $cartoon): Request
    {
        $cartoon->loadMissing('mainSponsor');
        $prompt = $cartoon->prompt();
        $cartoon->forceFill(['prompt' => $prompt])->save();

        $fields = [
            ['name' => 'model', 'contents' => (string) config('cartoon.model')],
            ['name' => 'prompt', 'contents' => $prompt],
            ['name' => 'size', 'contents' => (string) config('cartoon.size')],
            ['name' => 'quality', 'contents' => (string) config('cartoon.quality')],
            ['name' => 'n', 'contents' => '1'],
            $this->cartoonImageField($cartoon->photo_path, 'photo'),
        ];

        if ($cartoon->drawsLogo()) {
            $sponsor = $cartoon->mainSponsor;
            $fields[] = $this->cartoonImageField($sponsor->processed_logo_path ?: $sponsor->logo_path, 'logo');
        }

        $body = new MultipartStream($fields);

        return new Request('POST', (string) config('cartoon.endpoint'), [
            'Authorization' => 'Bearer '.config('services.openai.key'),
            'Content-Type' => 'multipart/form-data; boundary='.$body->getBoundary(),
        ], $body);
    }

    /**
     * One `image[]` part, read from a staged copy of the media file.
     *
     * @return array{name: string, contents: string, filename: string, headers: array<string, string>}
     */
    private function cartoonImageField(?string $path, string $name): array
    {
        $local = $path ? $this->stageMediaFile($path) : null;

        if ($local === null) {
            throw new \RuntimeException("the {$name} file is missing");
        }

        try {
            $contents = file_get_contents($local);
            $mime = mime_content_type($local) ?: 'image/jpeg';
        } finally {
            $this->discardStagedMediaFiles();
        }

        $extension = match ($mime) {
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => 'jpg',
        };

        return [
            'name' => 'image[]',
            'contents' => $contents,
            'filename' => "{$name}.{$extension}",
            'headers' => ['Content-Type' => $mime],
        ];
    }

    private function storeCartoonImage(Cartoon $cartoon, ResponseInterface $response): void
    {
        $data = json_decode((string) $response->getBody(), true);
        $image = base64_decode((string) ($data['data'][0]['b64_json'] ?? ''), true);

        if (! $image) {
            $this->retryOrFailCartoon($cartoon, 'The image service answered without an image.');

            return;
        }

        $rawPath = "cartoons/event-{$cartoon->event_id}/raw-".Str::uuid().'.png';
        Storage::disk('media')->put($rawPath, $image);

        $cartoon->forceFill([
            'raw_path' => $rawPath,
            'output_tokens' => $data['usage']['output_tokens'] ?? null,
        ])->save();

        $error = null;

        try {
            $this->frameCartoon($cartoon, $image);
        } catch (\Throwable $exception) {
            $error = 'Framing failed: '.$exception->getMessage();
            Log::warning("Cartoon {$cartoon->id} framing failed", ['exception' => $exception]);
        }

        $cartoon->forceFill(['status' => Cartoon::STATUS_DONE, 'error' => $error, 'finished_at' => now()])->save();

        try {
            $cartoon->sendToFotoQueue();
        } catch (\Throwable $exception) {
            Log::warning("Cartoon {$cartoon->id} could not go to the Foto Queue", ['exception' => $exception]);
        }

        $this->cartoonTally['done']++;
        $this->reportCartoon("Cartoon {$cartoon->id} done");
    }

    private function handleCartoonError(Cartoon $cartoon, mixed $reason): void
    {
        $response = $reason instanceof RequestException ? $reason->getResponse() : null;
        $body = $response ? json_decode((string) $response->getBody(), true) : null;
        $message = (string) ($body['error']['message'] ?? ($reason instanceof \Throwable ? $reason->getMessage() : 'Unknown error'));
        $code = (string) ($body['error']['code'] ?? '');

        if ($response?->getStatusCode() === 429 && $code !== 'insufficient_quota' && $code !== 'billing_hard_limit_reached') {
            $this->backOffCartoons($response);
            $cartoon->forceFill(['status' => Cartoon::STATUS_PENDING, 'claimed_at' => null, 'attempts' => max(0, $cartoon->attempts - 1)])->save();
            $this->reportCartoon("Cartoon {$cartoon->id} rate limited, back in line");

            return;
        }

        if (in_array($code, ['moderation_blocked', 'content_policy_violation'], true) || str_contains(strtolower($message), 'safety system')) {
            Log::info("Cartoon {$cartoon->id} refused: {$message}");
            $this->failCartoon($cartoon, Cartoon::REFUSED_MESSAGE);

            return;
        }

        $this->retryOrFailCartoon($cartoon, Str::limit($message, 500));
    }

    private function retryOrFailCartoon(Cartoon $cartoon, string $message): void
    {
        if ($cartoon->attempts < (int) config('cartoon.max_attempts')) {
            $cartoon->forceFill(['status' => Cartoon::STATUS_PENDING, 'claimed_at' => null, 'error' => $message])->save();
            $this->cartoonTally['retried']++;
            $this->reportCartoon("Cartoon {$cartoon->id} failed, trying again: {$message}");

            return;
        }

        $this->failCartoon($cartoon, $message);
    }

    private function failCartoon(Cartoon $cartoon, string $message): void
    {
        $cartoon->forceFill(['status' => Cartoon::STATUS_FAILED, 'error' => $message, 'finished_at' => now()])->save();
        $this->cartoonTally['failed']++;
        $this->reportCartoon("Cartoon {$cartoon->id} failed: {$message}");
    }

    /**
     * After a 429 every generator holds new calls until OpenAI's hint (or the
     * configured backoff) has passed.
     */
    private function backOffCartoons(ResponseInterface $response): void
    {
        $retryAfter = (int) ceil((float) ($response->getHeaderLine('retry-after') ?: 0));
        $seconds = $retryAfter > 0 ? min($retryAfter, 300) : (int) config('cartoon.rate_limit_backoff');

        Cache::put('cartoons:rate-limited-until', time() + $seconds, $seconds + 5);
    }

    /**
     * Seconds left before new calls may go out after a 429, or 0.
     */
    private function cartoonRateLimitWait(): int
    {
        return max(0, (int) Cache::get('cartoons:rate-limited-until', 0) - time());
    }

    private function reportCartoon(string $line): void
    {
        if ($this->cartoonReporter) {
            ($this->cartoonReporter)($line);
        }
    }
}
