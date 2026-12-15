<?php

namespace App\Http\Controllers;

use App\Support\Lately;
use Illuminate\Http\Response;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Entry;

class SitemapController extends Controller
{
    /**
     * The collections whose entries have pages of their own.
     *
     * @var list<string>
     */
    private const COLLECTIONS = ['pages', Lately::COLLECTION, 'newsletter'];

    /**
     * Build an XML sitemap of every published page, Log entry, and newsletter issue.
     */
    public function __invoke(Lately $lately): Response
    {
        $entries = Entry::query()
            ->whereIn('collection', self::COLLECTIONS)
            ->whereStatus('published')
            ->get()
            ->filter(fn (EntryContract $entry) => filled($entry->url()))
            ->map(fn (EntryContract $entry) => [
                'loc' => $entry->absoluteUrl(),
                'lastmod' => $entry->lastModified(),
            ]);

        $filters = collect(array_keys($lately->filters()))
            ->map(fn (string $type) => ['loc' => url("/log/{$type}"), 'lastmod' => null]);

        return response()
            ->view('feeds.sitemap', [
                'urls' => $entries->concat($filters)->unique('loc')->sortBy('loc')->values(),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
