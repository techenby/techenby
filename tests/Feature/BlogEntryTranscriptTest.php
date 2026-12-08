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
                'Andy',
                'Can Solo keep one agent per PR?',
                'data-tool-calls',
                'solo › help ×4',
                'ran &quot;List open PRs&quot;',
                '<p>Yes, with a small script.</p>',
            ], false);
    }

    #[Test]
    public function a_session_sits_in_one_window_titled_with_its_model_and_date(): void
    {
        $this->makePost([
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'My intro.']]],
            $this->set('session_marker', ['edge' => 'start', 'note' => 'Claude Opus 5.5 · 1 prompt', 'date' => '2026-12-03']),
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
                'data-session-window',
                'Claude Opus 5.5',
                '1 prompt',
                'datetime="2026-12-03"',
                'data-chat-prompt',
                'data-chat-reply',
                'Claude',
                '<p>Yes, with <code>solo-pr-agents</code>.</p>',
                '<p>My closing thought.</p>',
            ], false)
            ->assertDontSee('Session start')
            ->assertDontSee('Session end');
    }

    #[Test]
    public function a_regular_post_shows_a_session_in_a_window_too(): void
    {
        $this->makePost([
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Here is one message.']]],
            $this->set('session_marker', ['edge' => 'start', 'note' => 'Claude Opus 5.5 · 1 prompt']),
            $this->set('prompt', ['text' => 'For #136, does NativePHP support drag to reorder?']),
            $this->set('reply', ['text' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Not yet.']]]]]),
            $this->set('session_marker', ['edge' => 'end']),
        ], blueprint: 'post');

        $this->get('/log/transcript-test-post')
            ->assertOk()
            ->assertSeeInOrder([
                '<p>Here is one message.</p>',
                'data-session-window',
                'data-chat-prompt',
                'For #136, does NativePHP support drag to reorder?',
                'data-chat-reply',
                '<p>Not yet.</p>',
            ], false);
    }

    #[Test]
    public function the_steps_between_a_prompt_and_its_answer_fold_away(): void
    {
        $this->makePost([
            $this->set('session_marker', ['edge' => 'start', 'note' => 'Claude Opus 5.5 · 2 prompts']),
            ['type' => 'heading', 'attrs' => ['level' => 3], 'content' => [['type' => 'text', 'text' => 'Prompt 1']]],
            $this->set('prompt', ['text' => 'First question']),
            $this->set('tool_calls', ['calls' => ['ran "One"']]),
            $this->set('reply', ['text' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Checking something.']]]]]),
            $this->set('prompt', ['text' => 'A follow-up answer']),
            $this->set('tool_calls', ['calls' => ['ran "Two"']]),
            $this->set('reply', ['text' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'First answer.']]]]]),
            ['type' => 'heading', 'attrs' => ['level' => 3], 'content' => [['type' => 'text', 'text' => 'Prompt 2']]],
            $this->set('prompt', ['text' => 'Second question']),
            $this->set('reply', ['text' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Second answer.']]]]]),
            $this->set('session_marker', ['edge' => 'end']),
        ]);

        $html = $this->get('/log/transcript-test-post')
            ->assertOk()
            ->assertSeeInOrder([
                'First question',
                '<details class="group/steps">',
                'Show</span><span class="hidden group-open/steps:inline">Hide</span> 4 steps',
                '· 2 tool runs',
                'Checking something.',
                'A follow-up answer',
                '</details>',
                'First answer.',
                'Second question',
                'Second answer.',
            ], false)
            ->assertDontSee('Prompt 1')
            ->getContent();

        $this->assertSame(1, substr_count($html, 'group/steps"'));
    }

    #[Test]
    public function a_long_reply_shows_its_end_unless_it_closes_the_session(): void
    {
        $long = fn (string $word): array => ['text' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => str_repeat("{$word} ", 250)]]]]];

        $this->makePost([
            $this->set('session_marker', ['edge' => 'start']),
            $this->set('prompt', ['text' => 'First']),
            $this->set('reply', $long('middle')),
            $this->set('prompt', ['text' => 'Second']),
            $this->set('reply', $long('closing')),
            $this->set('session_marker', ['edge' => 'end']),
        ]);

        $html = $this->get('/log/transcript-test-post')->assertOk()->getContent();

        $this->assertSame(2, substr_count($html, 'Show the full reply'));
        $this->assertSame(1, substr_count($html, 'data-clamped:justify-end'));
        $this->assertSame(1, substr_count($html, 'data-clamped:mask-b-from-60%'));
        $this->assertLessThan(strpos($html, 'data-clamped:mask-b-from-60%'), strpos($html, 'data-clamped:justify-end'));
    }

    #[Test]
    public function an_update_is_dated_linked_from_the_title_and_listed_by_its_short_title(): void
    {
        $this->makePost([
            ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'What I liked']]],
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Plenty.']]],
            $this->set('update', ['title' => 'Yab folders for each PR', 'short_title' => 'Yab folders', 'date' => '2026-12-03']),
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'More since then.']]],
        ]);

        $this->get('/log/transcript-test-post')
            ->assertOk()
            ->assertSeeInOrder([
                'href="#update-yab-folders-for-each-pr"',
                'Updated Dec 3, 2026: Yab folders for each PR',
                '<h2 id="update-yab-folders-for-each-pr">Update: Yab folders for each PR</h2>',
                'datetime="2026-12-03"',
                'More since then.',
                'On this page',
                'What I liked',
                'Update: Yab folders</a>',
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
    public function the_window_escapes_its_title(): void
    {
        $html = view('components.blog.session-window', ['window' => ['title' => '<b>x</b>', 'meta' => null, 'date' => null, 'turns' => []]])->render();

        $this->assertStringContainsString('&lt;b&gt;x&lt;/b&gt;', $html);
    }

    #[Test]
    public function prompt_starts_a_paragraph_at_each_blank_line(): void
    {
        $html = view('blog.sets.prompt', ['text' => 'First line
same paragraph

Second paragraph'])->render();

        $this->assertSame(2, substr_count($html, '<p class="whitespace-pre-line">'));
        $this->assertStringContainsString('Andy', $html);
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
    private function makePost(array $content, string $blueprint = 'session'): void
    {
        $this->post = Entry::make()
            ->collection('log')
            ->blueprint($blueprint)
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
