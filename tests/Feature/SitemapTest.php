<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Entry;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    #[Test]
    public function the_sitemap_lists_every_published_page_and_log_entry(): void
    {
        $this->makeLogEntry('sitemap-test-post', published: true);

        $locations = $this->sitemapLocations();

        $this->assertContains(url('/'), $locations);
        $this->assertContains(url('/uses'), $locations);
        $this->assertContains(url('/log'), $locations);
        $this->assertContains(url('/log/tips'), $locations);
        $this->assertContains(url('/log/sitemap-test-post'), $locations);
    }

    #[Test]
    public function drafts_stay_out_of_the_sitemap(): void
    {
        $this->makeLogEntry('sitemap-test-draft', published: false);
        $this->updatePage('/friends', [])->published(false)->save();

        $locations = $this->sitemapLocations();

        $this->assertNotContains(url('/log/sitemap-test-draft'), $locations);
        $this->assertNotContains(url('/friends'), $locations);
    }

    #[Test]
    public function unlisted_entries_stay_out_of_the_sitemap(): void
    {
        $this->makeLogEntry('sitemap-test-unlisted', published: true, unlisted: true);

        $this->assertNotContains(url('/log/sitemap-test-unlisted'), $this->sitemapLocations());
    }

    #[Test]
    public function robots_txt_points_to_the_sitemap(): void
    {
        $this->assertStringContainsString('Sitemap: https://techenby.com/sitemap.xml', file_get_contents(public_path('robots.txt')));
    }

    /**
     * @return list<string>
     */
    private function sitemapLocations(): array
    {
        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $sitemap = simplexml_load_string($response->getContent());

        $this->assertNotFalse($sitemap);

        return collect(iterator_to_array($sitemap->url, false))->map(fn ($url) => (string) $url->loc)->all();
    }

    private function makeLogEntry(string $slug, bool $published, bool $unlisted = false): void
    {
        Entry::make()
            ->collection('log')
            ->blueprint('post')
            ->slug($slug)
            ->published($published)
            ->date(now()->subMinute())
            ->data(['title' => 'Sitemap test entry', 'unlisted' => $unlisted])
            ->save();
    }
}
