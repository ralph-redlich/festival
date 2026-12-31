<?php

namespace Tests\Feature;

use App\Filament\Admin\Pages\SiteSettings;
use App\Models\Setting;
use App\Services\FestivalService;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

class FestivalSettingsTest extends PanelTestCase
{
    private function save(array $data): Testable
    {
        return Livewire::test(SiteSettings::class)->fillForm($data)->call('save');
    }

    protected function setUp(): void
    {
        parent::setUp();

        Setting::create(['setting_name' => 'booking_start_date', 'setting_value' => json_encode('2020-01-01')]);
        $this->actingAs($this->admin());
        $this->usePanel('admin');
    }

    public function test_the_config_dates_are_used_until_dates_are_saved(): void
    {
        $this->assertSame(config('festival.festival_start_date'), FestivalService::festival_start_date());
        $this->assertNull(FestivalService::previousDates());
    }

    public function test_dates_for_a_later_year_keep_the_previous_edition(): void
    {
        $this->save(['festival_start_date' => '2027-10-09', 'festival_end_date' => '2027-10-16'])->assertHasNoFormErrors();
        $this->assertSame(['start' => '2026-10-10', 'end' => '2026-10-17'], FestivalService::previousDates());

        // Correcting the new dates must not replace the previous edition.
        $this->save(['festival_start_date' => '2027-10-02', 'festival_end_date' => '2027-10-09'])->assertHasNoFormErrors();
        $this->assertSame('2027-10-02', FestivalService::festival_start_date());
        $this->assertSame('2026-10-10', FestivalService::previousDates()['start']);
    }

    public function test_the_festival_cannot_end_before_it_starts(): void
    {
        $this->save(['festival_start_date' => '2027-10-09', 'festival_end_date' => '2027-10-01'])
            ->assertHasFormErrors(['festival_end_date']);
    }

    public function test_the_chosen_homepage_is_shown(): void
    {
        $this->travelTo('2027-01-05');
        $this->get('/')->assertViewIs('pages.home');

        foreach (array_keys(FestivalService::HOMEPAGES) as $view) {
            $this->save(['homepage' => $view])->assertHasNoFormErrors();
            $this->get('/')->assertOk()->assertViewIs("pages.{$view}");
        }
    }

    public function test_the_passed_homepages_follow_the_saved_dates(): void
    {
        $this->travelTo('2027-01-05');
        FestivalService::saveHomepage('home-after');
        $this->get('/')->assertSee('participated in the 2026')->assertSee('Join us again in 2027');

        FestivalService::saveDates('2027-10-09', '2027-10-16');
        $this->get('/')->assertSee('participated in the 2026')->assertSee('from Saturday, 9th October');
    }
}
