<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;
use Tests\TestCase;

class BlogEntryScreensTest extends TestCase
{
    private ?EntryContract $post = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('assets', ['url' => '/assets']);
        Storage::disk('assets')->putFileAs('blog/screens-test-post', UploadedFile::fake()->image('before.png', 60, 130), 'before.png');
        Storage::disk('assets')->putFileAs('blog/screens-test-post', UploadedFile::fake()->image('after.png', 60, 130), 'after.png');
    }

    protected function tearDown(): void
    {
        $this->post?->delete();

        parent::tearDown();
    }

    #[Test]
    public function a_post_shows_the_first_screen_with_buttons_to_step_through_the_rest(): void
    {
        $this->makePost([
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Before the screens']]],
            $this->screensSet([
                ['image' => 'blog/screens-test-post/before.png', 'alt' => 'The old bar', 'caption' => 'As built'],
                ['image' => 'blog/screens-test-post/after.png', 'alt' => 'The new bar', 'caption' => 'After five rounds'],
            ]),
        ]);

        $this->get('/log/screens-test-post')
            ->assertOk()
            ->assertSeeInOrder([
                '<p>Before the screens</p>',
                'data-phone-screens',
                'src="/assets/blog/screens-test-post/before.png"',
                'alt="The old bar"',
                'x-bind:class="{ \'invisible\': current !== 0 }"',
                'src="/assets/blog/screens-test-post/after.png"',
                'alt="The new bar"',
                'row-start-1 block h-auto w-full rounded-[2.35rem] invisible',
                'aria-label="Previous screen"',
                'of 2',
                'aria-label="Next screen"',
                'As built',
                'After five rounds',
            ], false);
    }

    #[Test]
    public function text_for_the_screens_sits_beside_the_phone(): void
    {
        $this->makePost([
            $this->screensSet([
                ['image' => 'blog/screens-test-post/before.png', 'alt' => 'The old bar', 'caption' => 'As built'],
                ['image' => 'blog/screens-test-post/after.png', 'alt' => 'The new bar', 'caption' => 'After five rounds'],
            ], text: [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Five rounds on one bar.']]]]),
        ]);

        $this->get('/log/screens-test-post')
            ->assertOk()
            ->assertSeeInOrder([
                'data-phone-screens-beside',
                '<p>Five rounds on one bar.</p>',
                'data-phone-screens',
                'alt="The old bar"',
            ], false);
    }

    #[Test]
    public function screens_without_a_screenshot_are_left_out(): void
    {
        $this->makePost([
            $this->screensSet([
                ['image' => 'blog/screens-test-post/before.png', 'alt' => 'The old bar', 'caption' => 'As built'],
                ['image' => 'blog/screens-test-post/missing.png', 'alt' => 'Nowhere', 'caption' => 'Lost'],
            ]),
        ]);

        $this->get('/log/screens-test-post')
            ->assertOk()
            ->assertSee('alt="The old bar"', false)
            ->assertDontSee('alt="Nowhere"', false)
            ->assertDontSee('aria-label="Next screen"', false);
    }

    /**
     * @param  list<array<string, mixed>>  $content
     */
    private function makePost(array $content): void
    {
        $this->post = Entry::make()
            ->collection('log')
            ->blueprint('post')
            ->slug('screens-test-post')
            ->date(now()->subMinute())
            ->data(['title' => 'Screens test post', 'content' => $content]);

        $this->post->save();
    }

    /**
     * @param  list<array{image: string, alt: string, caption: string}>  $screens
     * @param  list<array<string, mixed>>  $text
     * @return array<string, mixed>
     */
    private function screensSet(array $screens, array $text = []): array
    {
        return [
            'type' => 'set',
            'attrs' => [
                'id' => 'test-screens',
                'values' => ['type' => 'screens', 'screens' => $screens, 'text' => $text],
            ],
        ];
    }
}
