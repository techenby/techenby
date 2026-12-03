<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;
use Tests\TestCase;

class BlogEntryCalloutTest extends TestCase
{
    private ?EntryContract $post = null;

    protected function tearDown(): void
    {
        $this->post?->delete();

        parent::tearDown();
    }

    #[Test]
    public function a_post_renders_a_callout_between_its_text(): void
    {
        $this->makePost([
            $this->paragraph('Before the callout'),
            [
                'type' => 'set',
                'attrs' => [
                    'id' => 'test-callout',
                    'values' => [
                        'type' => 'callout',
                        'kind' => 'tip',
                        'text' => [
                            ['type' => 'paragraph', 'content' => [
                                ['type' => 'text', 'text' => 'Rebase '],
                                ['type' => 'text', 'marks' => [['type' => 'bold']], 'text' => 'before'],
                                ['type' => 'text', 'text' => ' you review.'],
                            ]],
                        ],
                    ],
                ],
            ],
            $this->paragraph('After the callout'),
        ]);

        $this->get('/log/callout-test-post')
            ->assertOk()
            ->assertSeeInOrder([
                '<p>Before the callout</p>',
                'data-callout="tip"',
                'Tip',
                '<p>Rebase <strong>before</strong> you review.</p>',
                '<p>After the callout</p>',
            ], false);
    }

    #[Test]
    public function callout_shows_its_label_instead_of_the_type_name(): void
    {
        $html = view('blog.sets.callout', [
            'kind' => 'note',
            'label' => 'FYI',
            'text' => '<p>Sunny Home is now SunnyHome.</p>',
        ])->render();

        $this->assertStringContainsString('FYI', $html);
        $this->assertStringNotContainsString('Note', $html);
    }

    #[Test]
    public function callout_escapes_its_label(): void
    {
        $html = view('blog.sets.callout', [
            'kind' => 'note',
            'label' => '<script>alert(1)</script>',
            'text' => '<p>Text</p>',
        ])->render();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    public function callout_falls_back_to_a_note_for_an_unknown_type(): void
    {
        $html = view('blog.sets.callout', [
            'kind' => 'celebration',
            'text' => '<p>Text</p>',
        ])->render();

        $this->assertStringContainsString('data-callout="note"', $html);
        $this->assertStringContainsString('Note', $html);
    }

    #[Test]
    public function callout_renders_nothing_without_text(): void
    {
        $html = view('blog.sets.callout', [
            'kind' => 'warning',
            'text' => '<p></p>',
        ])->render();

        $this->assertSame('', trim($html));
    }

    /**
     * @param  list<array<string, mixed>>  $content
     */
    private function makePost(array $content): void
    {
        $this->post = Entry::make()
            ->collection('log')
            ->blueprint('post')
            ->slug('callout-test-post')
            ->date(now()->subMinute())
            ->data(['title' => 'Callout test post', 'content' => $content]);

        $this->post->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function paragraph(string $text): array
    {
        return ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]];
    }
}
