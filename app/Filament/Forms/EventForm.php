<?php

namespace App\Filament\Forms;

use App\Models\Event;
use App\Models\Venue;
use App\Services\FestivalService;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;

class EventForm
{
    public const THEMES = [
        'connect' => 'Connect',
        'be_active' => 'Be Active',
        'take_notice' => 'Take Notice',
        'keep_learning' => 'Keep Learning',
        'give' => 'Give',
    ];

    public const TARGETS = [
        'everyone' => 'Everyone',
        'children' => 'Children',
        'teens' => 'Teens',
        'young-adults' => 'Young adults',
        'older-adults' => 'Older adults',
        'family' => 'Family',
        'workplace' => 'Workplace',
    ];

    public const TYPES = [
        'indoor' => 'Indoor',
        'outdoor' => 'Outdoor',
        'online' => 'Online',
    ];

    public const VISIBILITIES = [
        'public' => 'Public',
        'private' => 'Private',
        'external' => 'External booking',
    ];

    public static function visibility(?Event $event): string
    {
        return match (true) {
            (bool) $event?->is_external_booking => 'external',
            (bool) $event?->is_private => 'private',
            default => 'public',
        };
    }

    /**
     * @param  bool  $festivalDatesOnly  limit the date picker to the festival week (organisers)
     */
    public static function components(bool $festivalDatesOnly): array
    {
        $start = FestivalService::festival_start_date();
        $end = FestivalService::festival_end_date();

        // Events from earlier festivals stay editable.
        $limit = fn (?Event $record): bool => $festivalDatesOnly && (! $record || $record->start_date >= $start);

        return [
            Section::make('Event details')->columns(3)->columnSpanFull()->schema([
                TextInput::make('name')->label('Event name (title)')->required()->maxLength(255)->columnSpanFull(),
                DatePicker::make('start_date')
                    ->label('Date')
                    ->required()
                    ->minDate(fn (?Event $record) => $limit($record) ? $start : null)
                    ->maxDate(fn (?Event $record) => $limit($record) ? $end : null),
                TimePicker::make('start_time')->seconds(false)->required(),
                TimePicker::make('end_time')
                    ->seconds(false)
                    ->after('start_time')
                    ->validationMessages(['after' => 'The end time should be set after the start time'])
                    ->helperText('Leave blank if there is no set end time.'),
                Select::make('type')->label('Environment')->options(self::TYPES)->required()->live(),
                Select::make('venue_id')
                    ->label('Venue')
                    ->relationship('venue', 'name', fn ($query) => $query->orderBy('name'))
                    ->getOptionLabelFromRecordUsing(fn (Venue $venue) => trim("{$venue->name}, {$venue->town}", ', '))
                    ->searchable(['name', 'town'])
                    ->preload()
                    ->columnSpan(2)
                    ->required(fn (Get $get) => $get('type') !== 'online')
                    ->validationMessages(['required' => "Don't forget to select a venue"])
                    ->visible(fn (Get $get) => $get('type') !== 'online')
                    ->dehydratedWhenHidden()
                    ->dehydrateStateUsing(fn ($state, Get $get) => $get('type') === 'online' ? null : $state)
                    ->createOptionForm(VenueFields::make())
                    ->createOptionUsing(fn (array $data) => Venue::create([
                        ...$data,
                        'town' => trim($data['town']),
                        'county' => 'Kerry',
                        'user_id' => auth()->id(),
                    ])->getKey()),
                RichEditor::make('description')
                    ->label('Event details')
                    ->toolbarButtons([['bold', 'italic', 'underline', 'link'], ['bulletList', 'orderedList'], ['undo', 'redo']])
                    ->required()
                    ->helperText('Used to describe the event to the public in promotional material. Two to three sentences.')
                    ->columnSpanFull(),
                SpatieMediaLibraryFileUpload::make('cover')
                    ->label('Cover photo')
                    ->collection('cover')
                    ->disk('covers')
                    ->visibility('public')
                    ->image()
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/gif'])
                    ->nestedRecursiveRules(['extensions:png,jpg,jpeg,gif'])
                    ->maxSize(10240)
                    ->required(fn (string $operation) => $operation === 'create')
                    ->helperText('Add your logo if you have no image. Only upload photos of people if you have their permission.')
                    ->columnSpanFull(),
                self::jsonList('theme', self::THEMES)->label('5 Ways to Wellbeing')->required(),
                self::jsonList('target', self::TARGETS)->label('Target group'),
            ]),

            Section::make('Attendance')->columns(2)->columnSpanFull()->schema([
                Radio::make('visibility')
                    ->label('Event visibility')
                    ->options(self::VISIBILITIES)
                    ->descriptions([
                        'public' => 'People book on this site.',
                        'private' => 'Listed on the site without a registration form.',
                        'external' => 'People book on a page hosted elsewhere.',
                    ])
                    ->required()
                    ->live()
                    ->default('public')
                    ->afterStateHydrated(fn (Radio $component, ?Event $record) => $component->state(self::visibility($record)))
                    ->dehydrated(false),
                // The radio above is stored in these two columns.
                Hidden::make('is_private')->dehydrateStateUsing(fn (Get $get) => $get('visibility') === 'private'),
                Hidden::make('is_external_booking')->dehydrateStateUsing(fn (Get $get) => $get('visibility') === 'external'),
                TextInput::make('external_booking_url')
                    ->label('Booking page address')
                    ->placeholder('https://example.com/book')
                    ->url()
                    ->maxLength(255)
                    ->required(fn (Get $get) => $get('visibility') === 'external')
                    ->visible(fn (Get $get) => $get('visibility') === 'external')
                    ->dehydratedWhenHidden()
                    ->dehydrateStateUsing(fn ($state, Get $get) => $get('visibility') === 'external' ? $state : null),
                Toggle::make('wheelchair_accessible')->label('Wheelchair accessible'),
                Toggle::make('limited')->label('Limited spaces')->live(),
                TextInput::make('attendees')
                    ->label('Number of spaces')
                    ->integer()
                    ->minValue(0)
                    ->required(fn (Get $get) => (bool) $get('limited'))
                    ->visible(fn (Get $get) => (bool) $get('limited'))
                    ->dehydratedWhenHidden()
                    ->dehydrateStateUsing(fn ($state, Get $get) => $get('limited') ? (int) $state : 0),
                Toggle::make('disable_waiting_list')
                    ->label('Disable waiting list')
                    ->helperText('Once fully booked, people see that bookings are closed instead of joining a waiting list.')
                    ->visible(fn (Get $get) => (bool) $get('limited'))
                    ->dehydratedWhenHidden()
                    ->dehydrateStateUsing(fn ($state, Get $get) => $get('limited') && $state),
                TextInput::make('phone')
                    ->label('Contact phone')
                    ->tel()
                    ->required()
                    ->helperText('Shown on the event page for queries.'),
            ]),

            Section::make('Event facilitator')
                ->description('Only needed if different from the organiser.')
                ->columns(3)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('leader_name')->label('Name')->maxLength(255),
                    TextInput::make('leader_phone')->label('Phone')->maxLength(255),
                    TextInput::make('leader_email')->label('Email')->maxLength(255),
                ]),
        ];
    }

    /** The public pages json_decode() these columns, so they stay stored as JSON strings. */
    private static function jsonList(string $name, array $options): CheckboxList
    {
        return CheckboxList::make($name)
            ->options($options)
            ->columns(4)
            ->columnSpanFull()
            ->formatStateUsing(fn ($state): array => is_array($state) ? $state : self::decode($state))
            ->dehydrateStateUsing(fn ($state): string => json_encode(array_values($state ?? [])));
    }

    public static function decode(?string $value): array
    {
        $decoded = json_decode($value ?? '', true);

        return is_array($decoded) ? $decoded : [];
    }
}
