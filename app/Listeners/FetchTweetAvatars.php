<?php

namespace App\Listeners;

use App\Support\TweetAvatar;
use Statamic\Events\EntrySaving;

class FetchTweetAvatars
{
    public function __construct(public TweetAvatar $tweetAvatar) {}

    /**
     * Give every Tweet card with a link, but no picture yet, its author's
     * profile picture. A card that already has one is left alone, so
     * clearing the field is how to fetch a fresh picture.
     */
    public function handle(EntrySaving $event): void
    {
        $entry = $event->entry;
        $content = $entry->get('content');

        if (! is_array($content)) {
            return;
        }

        $changed = false;

        foreach ($content as $index => $node) {
            $values = $node['attrs']['values'] ?? null;

            if (($node['type'] ?? null) !== 'set' || ($values['type'] ?? null) !== 'tweet' || filled($values['avatar'] ?? null) || blank($values['url'] ?? null)) {
                continue;
            }

            $path = $this->tweetAvatar->fetch((string) $values['url'], (string) ($values['handle'] ?? ''));

            if ($path !== null) {
                $content[$index]['attrs']['values']['avatar'] = $path;
                $changed = true;
            }
        }

        if ($changed) {
            $entry->set('content', $content);
        }
    }
}
