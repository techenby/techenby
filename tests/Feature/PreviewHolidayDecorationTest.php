<?php

namespace Tests\Feature;

use App\Actions\PreviewHolidayDecoration;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\Action;
use Statamic\Facades\Entry;
use Statamic\Facades\User;
use Tests\TestCase;

class PreviewHolidayDecorationTest extends TestCase
{
    #[Test]
    public function running_it_opens_the_home_page_with_the_holidays_decoration_in_a_new_tab(): void
    {
        $this->actingAs(User::all()->first()->makeSuper());
        $holiday = $this->makeHoliday('pride');

        $response = $this->postJson(cp_route('collections.entries.actions.run', 'holidays'), [
            'action' => PreviewHolidayDecoration::handle(),
            'selections' => [$holiday->id()],
            'values' => [],
        ]);

        $response->assertOk()
            ->assertJsonPath('callback', ['openInNewTab', url('/') . '?holiday=pride'])
            ->assertJsonPath('message', false);
    }

    #[Test]
    public function it_is_offered_on_holidays_but_not_on_other_entries(): void
    {
        $this->actingAs(User::all()->first()->makeSuper());
        $holiday = $this->makeHoliday('winter');
        $logEntry = Entry::query()->where('collection', 'log')->first();

        $this->assertContains(PreviewHolidayDecoration::handle(), Action::for($holiday)->map->handle());
        $this->assertNotContains(PreviewHolidayDecoration::handle(), Action::for($logEntry)->map->handle());
    }

    #[Test]
    public function the_control_panel_can_open_links_in_a_new_tab(): void
    {
        $this->actingAs(User::all()->first()->makeSuper());

        $this->get(cp_route('dashboard'))
            ->assertOk()
            ->assertSee("Statamic.\$callbacks.add('openInNewTab'", false);
    }

    private function makeHoliday(string $decoration): EntryContract
    {
        $holiday = Entry::make()
            ->collection('holidays')
            ->slug("{$decoration}-test")
            ->data(['title' => 'Test holiday', 'decoration' => $decoration, 'starts_on' => '06-01', 'ends_on' => '06-30']);

        $holiday->save();

        return $holiday;
    }
}
