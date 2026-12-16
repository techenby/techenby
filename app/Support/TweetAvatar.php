<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Statamic\Facades\AssetContainer;

class TweetAvatar
{
    public const FOLDER = 'blog/tweet-avatars';

    /**
     * Download the profile picture for a post's author into the assets
     * container, and return its path there.
     *
     * Pictures come from unavatar.io, which knows how to find them for
     * X and Bluesky. A link from anywhere else, or a failed download,
     * returns null so the card falls back to the author's initial.
     */
    public function fetch(string $url, string $handle): ?string
    {
        $provider = $this->provider($url);
        $handle = ltrim(trim($handle), '@');

        if ($provider === null || $handle === '') {
            return null;
        }

        try {
            $response = Http::timeout(10)->get('https://unavatar.io/' . $provider . '/' . rawurlencode($handle), ['fallback' => 'false']);
        } catch (ConnectionException) {
            return null;
        }

        $extension = match (strtok((string) $response->header('Content-Type'), ';')) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => null,
        };

        if (! $response->successful() || $extension === null) {
            return null;
        }

        $path = self::FOLDER . '/' . $provider . '-' . Str::slug($handle) . '.' . $extension;
        $container = AssetContainer::find('assets');

        $container->disk()->put($path, $response->body());
        $container->makeAsset($path)->save();

        return $path;
    }

    /**
     * The unavatar.io provider for a post's link.
     */
    public function provider(string $url): ?string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $host = preg_replace('/^(www|mobile)\./', '', $host);

        return match ($host) {
            'x.com', 'twitter.com' => 'x',
            'bsky.app' => 'bluesky',
            default => null,
        };
    }
}
