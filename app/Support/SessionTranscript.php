<?php

namespace App\Support;

use Carbon\CarbonInterface;

/**
 * Gathers a session's transcript sets into windows: everything between a "Session start" and
 * "Session end" marker becomes one window of turns. A turn is my prompt, the steps Claude took
 * (folded away on the page), and the reply that answered it.
 *
 * @phpstan-type Block array{set: ?string, html?: string, values?: array<string, mixed>}
 * @phpstan-type Turn array{prompt: ?array<string, mixed>, steps: list<Block>, toolRuns: int, reply: ?array<string, mixed>, clamp: ?string}
 * @phpstan-type Window array{set: 'session_window', values: array{title: string, meta: ?string, date: ?CarbonInterface, turns: list<Turn>}}
 */
class SessionTranscript
{
    /**
     * Replies longer than this many words show a preview until they're opened.
     */
    public const CLAMP_WORDS = 200;

    /**
     * @param  list<Block>  $blocks
     * @return list<Block|Window>
     */
    public function layout(array $blocks, ?CarbonInterface $entryDate = null): array
    {
        $items = [];
        $window = null;

        foreach ($blocks as $block) {
            if ($window === null) {
                if ($this->isMarker($block, 'start')) {
                    $window = ['marker' => $block['values'] ?? [], 'blocks' => []];
                } elseif (! $this->isMarker($block, 'end')) {
                    $items[] = $block;
                }

                continue;
            }

            if ($this->isMarker($block, 'end')) {
                $items[] = $this->window($window['marker'], $window['blocks'], $entryDate);
                $window = null;

                continue;
            }

            $window['blocks'][] = $block;
        }

        // A session someone forgot to close still gets its window.
        if ($window !== null) {
            $items[] = $this->window($window['marker'], $window['blocks'], $entryDate);
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $marker
     * @param  list<Block>  $blocks
     * @return Window
     */
    private function window(array $marker, array $blocks, ?CarbonInterface $entryDate): array
    {
        $note = trim((string) ($marker['note'] ?? ''));
        [$title, $meta] = str_contains($note, ' · ')
            ? explode(' · ', $note, 2)
            : [$note, null];

        $turns = $this->turns($blocks);

        if ($turns !== []) {
            // Showing the end of the last reply would hide its summary, since nothing answers it.
            $last = array_key_last($turns);
            $turns[$last]['clamp'] = $turns[$last]['clamp'] === null ? null : 'start';
        }

        $date = $marker['date'] ?? null;

        return [
            'set' => 'session_window',
            'values' => [
                'title' => $title !== '' ? $title : 'Session',
                'meta' => $meta,
                'date' => $date instanceof CarbonInterface ? $date : $entryDate,
                'turns' => $turns,
            ],
        ];
    }

    /**
     * Headings like "Prompt 2" split a session into turns, so a follow-up answer stays inside
     * its turn's steps. Without headings, every prompt starts a turn.
     *
     * @param  list<Block>  $blocks
     * @return list<Turn>
     */
    private function turns(array $blocks): array
    {
        $splitsOnHeadings = collect($blocks)->contains(fn (array $block): bool => $this->isHeading($block));

        $groups = [];
        $current = null;

        foreach ($blocks as $block) {
            if ($this->isHeading($block)) {
                if ($current !== null) {
                    $groups[] = $current;
                }

                $current = [];

                continue;
            }

            if (! $splitsOnHeadings && ($block['set'] ?? null) === 'prompt' && $current !== null) {
                $groups[] = $current;
                $current = [];
            }

            $current ??= [];
            $current[] = $block;
        }

        if ($current !== null) {
            $groups[] = $current;
        }

        return array_values(array_map(fn (array $group): array => $this->turn($group), array_filter($groups)));
    }

    /**
     * @param  list<Block>  $blocks
     * @return Turn
     */
    private function turn(array $blocks): array
    {
        $prompt = ($blocks[0]['set'] ?? null) === 'prompt' ? array_shift($blocks)['values'] ?? [] : null;
        $reply = ($blocks !== [] && (end($blocks)['set'] ?? null) === 'reply') ? array_pop($blocks)['values'] ?? [] : null;

        return [
            'prompt' => $prompt,
            'steps' => array_values($blocks),
            'toolRuns' => count(array_filter($blocks, fn (array $block): bool => ($block['set'] ?? null) === 'tool_calls')),
            'reply' => $reply,
            'clamp' => $reply !== null && $this->wordCount($reply) > self::CLAMP_WORDS ? 'end' : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $reply
     */
    private function wordCount(array $reply): int
    {
        return str_word_count(strip_tags((string) ($reply['text'] ?? '')));
    }

    /**
     * @param  Block  $block
     */
    private function isMarker(array $block, string $edge): bool
    {
        return ($block['set'] ?? null) === 'session_marker' && (string) ($block['values']['edge'] ?? 'start') === $edge;
    }

    /**
     * A text block that's nothing but a heading, like "Prompt 1".
     *
     * @param  Block  $block
     */
    private function isHeading(array $block): bool
    {
        $html = preg_replace('/<p>\s*<\/p>/i', '', (string) ($block['html'] ?? '')) ?? '';

        return ($block['set'] ?? null) === null
            && preg_match('/^\s*<h[2-6][^>]*>.*?<\/h[2-6]>\s*$/is', $html) === 1;
    }
}
