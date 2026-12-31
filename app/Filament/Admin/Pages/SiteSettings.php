<?php

namespace App\Filament\Admin\Pages;

use App\Models\Setting;
use App\Services\FestivalService;
use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Cache;

class SiteSettings extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 6;

    protected static ?string $title = 'Settings';

    protected static ?string $slug = 'settings';

    protected string $view = 'filament.form-page';

    public ?array $data = [];

    public function mount(): void
    {
        $banner = json_decode(Setting::where('setting_name', 'homepage_banner')->value('setting_value') ?? '{}', true);

        $dates = FestivalService::dates();

        $this->form->fill([
            'festival_start_date' => $dates['start'],
            'festival_end_date' => $dates['end'],
            'homepage' => FestivalService::homepage(),
            'booking_start_date' => $this->storedBookingDate(),
            'banner_text' => $banner['text'] ?? '',
            'banner_visibility' => (bool) ($banner['visibility'] ?? false),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Festival dates')
                ->description(fn () => $this->previousEdition())
                ->columns(2)
                ->schema([
                    DatePicker::make('festival_start_date')->label('Start of festival')->required(),
                    DatePicker::make('festival_end_date')->label('End of festival')->required()->afterOrEqual('festival_start_date'),
                ]),
            Section::make('Homepage')->schema([
                Select::make('homepage')
                    ->label('Homepage to show')
                    ->options(FestivalService::HOMEPAGES)
                    ->selectablePlaceholder(false)
                    ->required(),
            ]),
            Section::make('Bookings')->schema([
                DatePicker::make('booking_start_date')
                    ->label('Start of booking')
                    ->required()
                    // Only a new value has to be in the future, so an old date does not block saving the banner.
                    ->rule(fn () => function (string $attribute, $value, \Closure $fail) {
                        $date = substr((string) $value, 0, 10);

                        if ($date !== $this->storedBookingDate() && $date < today()->toDateString()) {
                            $fail('The booking date cannot be earlier than today');
                        }
                    }),
            ]),
            Section::make('Homepage banner')->schema([
                Textarea::make('banner_text')->label('Banner text')->rows(4)->required(fn ($get) => (bool) $get('banner_visibility')),
                Toggle::make('banner_visibility')->label('Show homepage banner')->live(),
            ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        FestivalService::saveDates(
            substr($data['festival_start_date'], 0, 10),
            substr($data['festival_end_date'], 0, 10),
        );
        FestivalService::saveHomepage($data['homepage']);

        Setting::updateOrCreate(
            ['setting_name' => 'booking_start_date'],
            ['setting_value' => json_encode(substr($data['booking_start_date'], 0, 10))],
        );

        $banner = json_encode(['text' => (string) $data['banner_text'], 'visibility' => (bool) $data['banner_visibility']]);

        Setting::updateOrCreate(['setting_name' => 'homepage_banner'], ['setting_value' => $banner]);
        Cache::put('homepage_banner', $banner, now()->addDays(30));

        Notification::make()->title('Settings saved')->success()->send();
    }

    private function previousEdition(): string
    {
        $previous = FestivalService::previousDates();

        if (! $previous) {
            return 'When you save dates for a later year, the current ones are kept as the previous edition.';
        }

        $format = fn (string $date) => Carbon::parse($date)->format('j M Y');

        return "Previous edition: {$format($previous['start'])} to {$format($previous['end'])}";
    }

    private function storedBookingDate(): ?string
    {
        return json_decode(Setting::where('setting_name', 'booking_start_date')->value('setting_value') ?? 'null');
    }
}
