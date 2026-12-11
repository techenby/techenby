<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SiteBrandingTest extends TestCase
{
    #[Test]
    public function pages_link_the_favicon_and_apple_touch_icon(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="icon" href="/favicon.ico" sizes="32x32">', false)
            ->assertSee('<link rel="icon" href="/favicon.svg" type="image/svg+xml">', false)
            ->assertSee('<link rel="apple-touch-icon" href="/apple-touch-icon.png">', false);
    }

    #[Test]
    public function the_linked_icon_files_exist_and_are_copied_into_the_static_build(): void
    {
        foreach (['favicon.ico', 'favicon.svg', 'apple-touch-icon.png'] as $file) {
            $this->assertFileExists(public_path($file));
            $this->assertSame($file, config('statamic.ssg.copy')[public_path($file)] ?? null);
        }
    }

    #[Test]
    public function the_wordmark_links_home_with_an_accessible_name(): void
    {
        $this->get('/log')
            ->assertOk()
            ->assertSee('role="img" aria-label="TechEnby"', false)
            ->assertSee('fill-enby-purple dark:fill-enby-yellow', false);
    }

    #[Test]
    public function the_sidebar_uses_the_avatar_from_the_globals(): void
    {
        $this->get('/log')
            ->assertOk()
            ->assertSee('src="/assets/avatar-2025-square.jpeg"', false)
            ->assertDontSee('unavatar.io', false);
    }

    #[Test]
    public function the_homepage_shows_the_avatar_on_mobile_in_addition_to_the_sidebar(): void
    {
        $response = $this->get('/')->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'src="/assets/avatar-2025-square.jpeg"'));
        $response->assertSee('lg:hidden', false);
    }

    #[Test]
    public function holiday_lights_and_santa_hat_render_only_behind_the_seasonal_flag(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('const isHolidaySeason = today.getMonth() === 11 || (today.getMonth() === 0 && today.getDate() <= 5);', false)
            ->assertSee("root.toggleAttribute('data-holiday', isHolidaySeason && holidayFlare !== 'false');", false)
            ->assertSee('holiday-only holiday-lights', false)
            ->assertSee('holiday-only pointer-events-none absolute', false);
    }

    #[Test]
    public function holiday_flare_can_be_turned_off(): void
    {
        config(['app.holiday_flare' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('isHolidaySeason', false)
            ->assertDontSee('holiday-lights', false)
            ->assertDontSee('x-model="holidayFlare"', false);
    }
}
