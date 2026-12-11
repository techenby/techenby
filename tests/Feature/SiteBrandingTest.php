<?php

namespace Tests\Feature;

use Illuminate\Support\Js;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Entry;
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
    public function the_head_script_schedules_each_published_holiday_by_its_decoration(): void
    {
        Entry::query()->where('collection', 'holidays')->get()->each->delete();
        $this->makeHoliday('pride-month', 'pride', '06-01', '06-30');
        $this->makeHoliday('winter-holidays', 'winter', '12-01', '01-05');
        $this->makeHoliday('draft-holiday', 'winter', '03-01', '03-02', published: false);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('?? ' . Js::from([
                ['decoration' => 'pride', 'startsOn' => '06-01', 'endsOn' => '06-30'],
                ['decoration' => 'winter', 'startsOn' => '12-01', 'endsOn' => '01-05'],
            ]) . '.find(', false);
        $response->assertSee('holiday-pride holiday-lights', false)
            ->assertSee('holiday-flag holiday-flag-rainbow', false)
            ->assertSee('holiday-winter holiday-lights', false)
            ->assertSee('holiday-winter pointer-events-none absolute', false);
    }

    #[Test]
    public function only_decorations_with_a_holiday_are_strung_across_the_page(): void
    {
        Entry::query()->where('collection', 'holidays')->get()->each->delete();
        $this->makeHoliday('pride-month', 'pride', '06-01', '06-30');

        $this->get('/')
            ->assertOk()
            ->assertSee('holiday-pride holiday-lights', false)
            ->assertDontSee('holiday-winter holiday-lights', false);
    }

    #[Test]
    public function a_shorter_holiday_inside_a_longer_one_is_scheduled_first_so_it_wins_its_days(): void
    {
        Entry::query()->where('collection', 'holidays')->get()->each->delete();
        $this->makeHoliday('winter-holidays', 'winter', '12-01', '01-05');
        $this->makeHoliday('new-years-eve', 'newyear', '12-31', '01-01');

        $this->get('/')
            ->assertOk()
            ->assertSee('?? ' . Js::from([
                ['decoration' => 'newyear', 'startsOn' => '12-31', 'endsOn' => '01-01'],
                ['decoration' => 'winter', 'startsOn' => '12-01', 'endsOn' => '01-05'],
            ]) . '.find(', false);
    }

    #[Test]
    public function spooky_season_hangs_cobwebs_instead_of_a_string(): void
    {
        Entry::query()->where('collection', 'holidays')->get()->each->delete();
        $this->makeHoliday('spooky-season', 'spooky', '10-01', '10-31');
        $this->makeHoliday('andys-birthday', 'birthday', '07-16', '07-16');

        $this->get('/')
            ->assertOk()
            ->assertSee('holiday-spooky pointer-events-none fixed', false)
            ->assertSee('holiday-spider', false)
            ->assertDontSee('holiday-spooky holiday-lights', false)
            ->assertSee('holiday-birthday holiday-lights', false)
            ->assertSee('holiday-flag holiday-flag-pennant-red', false);
    }

    #[Test]
    public function a_draft_holidays_decoration_can_be_previewed_but_is_never_scheduled(): void
    {
        Entry::query()->where('collection', 'holidays')->get()->each->delete();
        $this->makeHoliday('pride-month', 'pride', '06-01', '06-30', published: false);

        $this->get('/')
            ->assertOk()
            ->assertSee('const previewDecoration = ' . Js::from(['pride']) . '.includes(requestedDecoration)', false)
            ->assertSee('?? [].find(', false)
            ->assertSee('holiday-pride holiday-lights', false);
    }

    #[Test]
    public function holiday_flare_can_be_turned_off(): void
    {
        config(['app.holiday_flare' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('const monthDay', false)
            ->assertDontSee('holiday-lights', false)
            ->assertDontSee('x-model="holidayFlare"', false);
    }

    private function makeHoliday(string $slug, string $decoration, string $startsOn, string $endsOn, bool $published = true): void
    {
        Entry::make()
            ->collection('holidays')
            ->slug($slug)
            ->published($published)
            ->data(['title' => $slug, 'decoration' => $decoration, 'starts_on' => $startsOn, 'ends_on' => $endsOn])
            ->save();
    }
}
