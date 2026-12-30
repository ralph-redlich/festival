<?php

namespace App\Filament\Admin\Resources\AttendeeResource\Pages;

use App\Exports\AttendeeAdminExport;
use App\Filament\Admin\Resources\AttendeeResource;
use App\Models\Attendee;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Maatwebsite\Excel\Facades\Excel;

class ListAttendees extends ListRecords
{
    protected static string $resource = AttendeeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('export')
                ->label('Export attendees')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn () => Excel::download(
                    new AttendeeAdminExport($this->getFilteredTableQuery()->pluck('id')->all()),
                    'all-attendee-list.xlsx',
                )),
            Action::make('deleteByYear')
                ->label('Delete by year')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->modalDescription('Removes every attendee who registered in the chosen year. No emails are sent.')
                ->modalSubmitActionLabel('Delete attendees')
                ->schema([
                    Select::make('year')
                        ->options(fn () => Attendee::pluck('created_at')->map->year->unique()->sortDesc()
                            ->mapWithKeys(fn ($year) => [$year => $year])->all())
                        ->required(),
                ])
                ->action(function (array $data) {
                    // A bulk delete skips the observer, so no waiting-list promotions or emails.
                    $count = Attendee::whereYear('created_at', $data['year'])->delete();

                    Notification::make()->title("Deleted {$count} attendees from {$data['year']}")->success()->send();
                }),
        ];
    }
}
