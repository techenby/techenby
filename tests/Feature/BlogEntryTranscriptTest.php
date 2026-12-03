<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;
use Tests\TestCase;

class BlogEntryTranscriptTest extends TestCase
{
    private ?EntryContract $post = null;

    protected function tearDown(): void
    {
        $this->post?->delete();

        parent::tearDown();
    }

    #[Test]
    public function a_post_renders_a_prompt_and_its_tool_calls_between_replies(): void
    {
        $this->makePost([
            $this->set('prompt', ['text' => 'Can Solo keep one agent per PR?']),
            $this->set('tool_calls', ['calls' => ['solo › help ×4', 'ran "List open PRs"']]),
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Yes, with a small script.']]],
        ]);

        $this->get('/log/transcript-test-post')
            ->assertOk()
            ->assertSeeInOrder([
                'data-chat-prompt',
                'Me',
                'Can Solo keep one agent per PR?',
                'data-tool-calls',
                'solo › help ×4',
                'ran &quot;List open PRs&quot;',
                '<p>Yes, with a small script.</p>',
            ], false);
    }

    #[Test]
    public function a_session_brackets_claudes_reply_with_markers_apart_from_my_own_writing(): void
    {
        $this->makePost([
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'My intro.']]],
            $this->set('session_marker', ['edge' => 'start', 'note' => 'Claude Opus 5.5 · 1 prompt']),
            $this->set('prompt', ['text' => 'Can Solo keep one agent per PR?']),
            $this->set('reply', ['text' => [
                ['type' => 'paragraph', 'content' => [
                    ['type' => 'text', 'text' => 'Yes, with '],
                    ['type' => 'text', 'marks' => [['type' => 'code']], 'text' => 'solo-pr-agents'],
                    ['type' => 'text', 'text' => '.'],
                ]],
            ]]),
            $this->set('session_marker', ['edge' => 'end']),
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'My closing thought.']]],
        ]);

        $this->get('/log/transcript-test-post')
            ->assertOk()
            ->assertSeeInOrder([
                '<p>My intro.</p>',
                'Session start',
                'Claude Opus 5.5 · 1 prompt',
                'data-chat-prompt',
                'data-chat-reply',
                'Claude',
                '<p>Yes, with <code>solo-pr-agents</code>.</p>',
                'Session end',
                '<p>My closing thought.</p>',
            ], false);
    }

    #[Test]
    public function reply_shows_its_label_instead_of_claude(): void
    {
        $html = view('blog.sets.reply', ['label' => 'Codex', 'text' => '<p>Done.</p>'])->render();

        $this->assertStringContainsString('Codex', $html);
        $this->assertStringNotContainsString('Claude', $html);
    }

    #[Test]
    public function reply_renders_nothing_without_text(): void
    {
        $this->assertSame('', trim(view('blog.sets.reply', ['text' => '<p></p>'])->render()));
    }

    #[Test]
    public function session_marker_escapes_its_note(): void
    {
        $html = view('blog.sets.session_marker', ['edge' => 'end', 'note' => '<b>x</b>'])->render();

        $this->assertStringContainsString('Session end', $html);
        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
    }

    #[Test]
    public function prompt_shows_its_label_instead_of_me(): void
    {
        $html = view('blog.sets.prompt', ['label' => 'I answered', 'text' => 'Yes'])->render();

        $this->assertStringContainsString('I answered', $html);
        $this->assertStringNotContainsString('Me', $html);
    }

    #[Test]
    public function prompt_escapes_its_text(): void
    {
        $html = view('blog.sets.prompt', ['text' => '<script>alert(1)</script>'])->render();

        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    #[Test]
    public function prompt_renders_nothing_without_text(): void
    {
        $this->assertSame('', trim(view('blog.sets.prompt', ['text' => '  '])->render()));
    }

    #[Test]
    public function tool_calls_tuck_all_but_three_away_when_there_are_more_than_five(): void
    {
        $html = view('blog.sets.tool_calls', ['calls' => ['one', 'two', 'three', 'four', 'five', 'six']])->render();

        $this->assertStringContainsString('<details', $html);
        $this->assertStringContainsString('3 more', $html);
        $this->assertLessThan(strpos($html, '<details'), strpos($html, 'three'));
        $this->assertGreaterThan(strpos($html, '<details'), strpos($html, 'four'));
    }

    #[Test]
    public function tool_calls_show_all_five_without_tucking_any_away(): void
    {
        $html = view('blog.sets.tool_calls', ['calls' => ['one', 'two', 'three', 'four', 'five']])->render();

        $this->assertStringNotContainsString('<details', $html);
        $this->assertStringContainsString('five', $html);
    }

    #[Test]
    public function tool_calls_escape_each_call(): void
    {
        $html = view('blog.sets.tool_calls', ['calls' => ['read <b>x</b>']])->render();

        $this->assertStringContainsString('read &lt;b&gt;x&lt;/b&gt;', $html);
    }

    #[Test]
    public function tool_calls_render_nothing_without_calls(): void
    {
        $this->assertSame('', trim(view('blog.sets.tool_calls', ['calls' => ['', ' ']])->render()));
    }

    /**
     * @param  list<array<string, mixed>>  $content
     */
    private function makePost(array $content): void
    {
        $this->post = Entry::make()
            ->collection('log')
            ->blueprint('session')
            ->slug('transcript-test-post')
            ->date(now()->subMinute())
            ->data(['title' => 'Transcript test post', 'content' => $content]);

        $this->post->save();
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function set(string $type, array $values): array
    {
        return ['type' => 'set', 'attrs' => ['id' => "test-{$type}", 'values' => ['type' => $type, ...$values]]];
    }
}
