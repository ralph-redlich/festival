<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Festival dates and homepage choice, edited on the admin Settings page.
 * The dates in config/festival.php are used until some have been saved.
 */
class FestivalService
{
    /** View name => label in the Settings dropdown. */
    public const HOMEPAGES = [
        'home' => 'Upcoming edition',
        'home-wait' => 'Just passed: waiting for the next programme',
        'home-after' => 'Just passed: thank you for participating',
    ];

    /** @return array{start: string, end: string} */
    public static function dates(): array
    {
        return self::read('festival_dates') ?? [
            'start' => config('festival.festival_start_date'),
            'end' => config('festival.festival_end_date'),
        ];
    }

    /** @return array{start: string, end: string}|null */
    public static function previousDates(): ?array
    {
        return self::read('previous_festival_dates');
    }

    public static function festival_start_date(): string
    {
        return self::dates()['start'];
    }

    public static function festival_end_date(): string
    {
        return self::dates()['end'];
    }

    /** Saving dates for a later year keeps the replaced ones as the previous edition. */
    public static function saveDates(string $start, string $end): void
    {
        $current = self::dates();

        if (Carbon::parse($start)->year > Carbon::parse($current['start'])->year) {
            self::write('previous_festival_dates', $current);
        }

        self::write('festival_dates', ['start' => $start, 'end' => $end]);
    }

    /** The dates of the edition still to finish, or null if no new dates are set yet. */
    public static function upcomingDates(): ?array
    {
        $dates = self::dates();

        return $dates['end'] >= today()->toDateString() ? $dates : null;
    }

    /** The year of the most recent edition that has finished. */
    public static function lastEditionYear(): int
    {
        $last = self::upcomingDates() ? self::previousDates() : self::dates();

        return $last ? Carbon::parse($last['start'])->year : Carbon::parse(self::festival_start_date())->year - 1;
    }

    /**
     * The newest programme in public/img, named kmhwf-YEAR.pdf with kmhwf-YEAR-thumb.jpg.
     *
     * @return array{year: int, pdf: string, thumb: string}|null
     */
    public static function latestProgramme(): ?array
    {
        $years = collect(glob(public_path('img/kmhwf-*.pdf')))
            ->map(fn (string $file) => preg_match('/kmhwf-(\d{4})\.pdf$/', $file, $match) ? (int) $match[1] : null)
            ->filter();

        if ($years->isEmpty()) {
            return null;
        }

        $year = $years->max();

        return ['year' => $year, 'pdf' => "img/kmhwf-{$year}.pdf", 'thumb' => "img/kmhwf-{$year}-thumb.jpg"];
    }

    public static function homepage(): string
    {
        $view = self::read('homepage');

        return is_string($view) && array_key_exists($view, self::HOMEPAGES) ? $view : 'home';
    }

    public static function saveHomepage(string $view): void
    {
        self::write('homepage', $view);
    }

    public static function generateDropDownDates()
    {
        $period = CarbonPeriod::create(self::festival_start_date(), '1 day', self::festival_end_date());

        $datesArray = [];
        foreach ($period as $date) {
            $datesArray[] = $date->format('Y-m-d');
        }

        return $datesArray;
    }

    private static function read(string $name): mixed
    {
        return json_decode(Setting::where('setting_name', $name)->value('setting_value') ?? 'null', true);
    }

    private static function write(string $name, mixed $value): void
    {
        Setting::updateOrCreate(['setting_name' => $name], ['setting_value' => json_encode($value)]);
    }
}
