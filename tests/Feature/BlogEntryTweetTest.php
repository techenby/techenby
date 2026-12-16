<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;
use Tests\TestCase;

class BlogEntryTweetTest extends TestCase
{
    private ?EntryContract $post = null;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('assets', ['url' => '/assets']);
        Http::preventStrayRequests();
    }

    protected function tearDown(): void
    {
        $this->post?->delete();

        parent::tearDown();
    }

    #[Test]
    public function a_post_renders_a_tweet_between_its_text(): void
    {
        Http::fake(['unavatar.io/*' => Http::response('', 404)]);

        $this->makePost([
            $this->paragraph('Before the tweet'),
            [
                'type' => 'set',
                'attrs' => [
                    'id' => 'test-tweet',
                    'values' => [
                        'type' => 'tweet',
                        'name' => 'Zuzana',
                        'handle' => '@zuzana_kunckova',
                        'text' => "First paragraph.\n\nSecond paragraph.",
                        'quote' => 'Text from the screenshot.',
                        'url' => 'https://x.com/zuzana_kunckova/status/1',
                        'date' => '2026-12-15',
                    ],
                ],
            ],
            $this->paragraph('After the tweet'),
        ]);

        $this->get('/log/tweet-test-post')
            ->assertOk()
            ->assertSeeInOrder([
                '<p>Before the tweet</p>',
                'data-tweet',
                'Zuzana',
                '@zuzana_kunckova',
                'First paragraph.',
                'Second paragraph.',
                'data-tweet-quote',
                'Text from the screenshot.',
                'Dec 15, 2026',
                'href="https://x.com/zuzana_kunckova/status/1"',
                '<p>After the tweet</p>',
            ], false);
    }

    #[Test]
    public function saving_a_post_fetches_the_profile_picture_for_an_x_link(): void
    {
        Http::fake(['unavatar.io/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg'])]);

        $this->makePost([$this->tweet(['url' => 'https://x.com/zuzana_kunckova/status/1'])]);

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://unavatar.io/x/zuzana_kunckova'));
        Storage::disk('assets')->assertExists('blog/tweet-avatars/x-zuzana-kunckova.jpg');

        $this->get('/log/tweet-test-post')
            ->assertOk()
            ->assertSee('src="/assets/blog/tweet-avatars/x-zuzana-kunckova.jpg"', false);
    }

    #[Test]
    public function saving_a_post_fetches_a_bluesky_profile_picture(): void
    {
        Http::fake(['unavatar.io/*' => Http::response('png-bytes', 200, ['Content-Type' => 'image/png'])]);

        $this->makePost([$this->tweet(['url' => 'https://bsky.app/profile/someone.bsky.social/post/1', 'handle' => 'someone.bsky.social'])]);

        Http::assertSent(fn ($request) => str_starts_with($request->url(), 'https://unavatar.io/bluesky/someone.bsky.social'));
        Storage::disk('assets')->assertExists('blog/tweet-avatars/bluesky-someonebskysocial.png');
    }

    #[Test]
    public function a_tweet_that_already_has_a_picture_is_not_fetched_again(): void
    {
        Http::fake();

        $this->makePost([$this->tweet(['url' => 'https://x.com/zuzana_kunckova/status/1', 'avatar' => 'blog/tweet-avatars/mine.jpg'])]);

        Http::assertNothingSent();
    }

    #[Test]
    public function a_link_from_elsewhere_is_not_fetched(): void
    {
        Http::fake();

        $this->makePost([$this->tweet(['url' => 'https://mastodon.social/@someone/1'])]);

        Http::assertNothingSent();
    }

    #[Test]
    public function a_failed_fetch_falls_back_to_the_initial(): void
    {
        Http::fake(['unavatar.io/*' => Http::response('{"error":"not found"}', 404, ['Content-Type' => 'application/problem+json'])]);

        $this->makePost([$this->tweet(['url' => 'https://x.com/zuzana_kunckova/status/1'])]);

        $this->assertNull($this->post->get('content')[0]['attrs']['values']['avatar'] ?? null);
        $this->get('/log/tweet-test-post')
            ->assertOk()
            ->assertSee('data-tweet', false)
            ->assertDontSee('tweet-avatars', false);
    }

    #[Test]
    public function tweet_labels_its_attached_text_with_who_wrote_it(): void
    {
        $html = view('blog.sets.tweet', [
            'handle' => 'zuzana_kunckova',
            'text' => 'The reply',
            'quote' => 'The post being replied to',
            'quote_by' => 'Replying to @stevebauman',
        ])->render();

        $this->assertMatchesRegularExpression('/data-tweet-quote.*Replying to @stevebauman.*The post being replied to/s', $html);
    }

    #[Test]
    public function tweet_does_not_double_the_at_sign_in_its_handle(): void
    {
        $html = view('blog.sets.tweet', ['handle' => '@someone', 'text' => 'Hi'])->render();

        $this->assertStringContainsString('@someone', $html);
        $this->assertStringNotContainsString('@@someone', $html);
    }

    #[Test]
    public function tweet_drops_a_link_that_is_not_http(): void
    {
        $html = view('blog.sets.tweet', [
            'handle' => 'someone',
            'text' => 'Hi',
            'url' => 'javascript:alert(1)',
        ])->render();

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('View the original post', $html);
    }

    #[Test]
    public function tweet_escapes_its_text(): void
    {
        $html = view('blog.sets.tweet', [
            'name' => '<b>Name</b>',
            'handle' => 'someone',
            'text' => '<script>alert(1)</script>',
            'quote' => '<img src=x>',
        ])->render();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('<b>', $html);
    }

    #[Test]
    public function tweet_renders_nothing_without_text_or_a_handle(): void
    {
        $this->assertSame('', trim(view('blog.sets.tweet', ['handle' => 'someone', 'text' => ' '])->render()));
        $this->assertSame('', trim(view('blog.sets.tweet', ['handle' => '', 'text' => 'Hi'])->render()));
    }

    /**
     * @param  list<array<string, mixed>>  $content
     */
    private function makePost(array $content): void
    {
        $this->post = Entry::make()
            ->collection('log')
            ->blueprint('post')
            ->slug('tweet-test-post')
            ->date(now()->subMinute())
            ->data(['title' => 'Tweet test post', 'content' => $content]);

        $this->post->save();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function tweet(array $values): array
    {
        return [
            'type' => 'set',
            'attrs' => [
                'id' => 'test-tweet',
                'values' => [
                    'type' => 'tweet',
                    'name' => 'Zuzana',
                    'handle' => 'zuzana_kunckova',
                    'text' => 'Hi',
                    ...$values,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function paragraph(string $text): array
    {
        return ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
    }
}
