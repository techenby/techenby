<?php

namespace App\Providers;

use App\Support\Lately;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Mechanisms\FrontendAssets\FrontendAssets;
use Livewire\Mechanisms\HandleRequests\EndpointResolver;
use Statamic\Facades\Entry;
use Statamic\Statamic;
use Statamic\StaticSite\SSG;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            // The static site generator renders every page in one process, and Livewire
            // only prints its scripts once per process, so reset that for every page.
            View::creator('components.layout', function (): void {
                $assets = app(FrontendAssets::class);
                $assets->hasRenderedScripts = false;
                $assets->hasRenderedStyles = false;
            });
        }

        // Control panel actions can only call named callbacks, so give them one that opens a link in a new tab.
        Statamic::inlineScript("document.addEventListener('DOMContentLoaded', () => Statamic.\$callbacks.add('openInNewTab', (url) => window.open(url, '_blank', 'noopener')))");

        // Plain Laravel routes aren't crawled by the generator, so list the Log filters, their feeds, the sitemap, and the friends OPML.
        SSG::addUrls(function (): array {
            $types = array_keys(app(Lately::class)->filters());
            $friends = Entry::findByUri('/friends');

            return collect($types)
                ->flatMap(fn (string $type) => ["/log/{$type}", "/log/{$type}/feed.xml"])
                ->push('/log/feed.xml', '/sitemap.xml')
                ->when($friends?->published(), fn ($urls) => $urls->push('/friends.opml'))
                ->all();
        });

        SSG::after(function (): void {
            $destination = config('statamic.ssg.destination');
            $minified = ! config('app.debug');

            // Flux and Livewire serve their JavaScript from routes the generator can't save, so copy the files over.
            $scripts = [
                base_path('vendor/livewire/flux-pro/dist/' . ($minified ? 'flux.min.js' : 'flux.js')) => $minified ? '/flux/flux.min.js' : '/flux/flux.js',
                base_path('vendor/livewire/livewire/dist/' . ($minified ? 'livewire.min.js' : 'livewire.js')) => EndpointResolver::scriptPath($minified),
            ];

            foreach ($scripts as $source => $path) {
                File::ensureDirectoryExists(dirname($destination . $path));
                File::copy($source, $destination . $path);
            }
        });
    }
}
