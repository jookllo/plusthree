<?php

namespace App\Filament\Resources\Subscribers\Tables;

use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class SubscribersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('email')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->description(fn (Subscriber $record): ?string => $record->name),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (SubscriberStatus $state): string => $state->label())
                    ->color(fn (SubscriberStatus $state): string => match ($state) {
                        SubscriberStatus::Pending => 'warning',
                        SubscriberStatus::Confirmed => 'success',
                        SubscriberStatus::Unsubscribed => 'gray',
                    }),
                TextColumn::make('source')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                TextColumn::make('confirmed_at')
                    ->label('Confirmed')
                    ->dateTime('j M Y H:i')
                    ->timezone('Africa/Nairobi')
                    ->placeholder('Not yet')
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label('Signed up')
                    ->dateTime('j M Y H:i')
                    ->timezone('Africa/Nairobi')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(SubscriberStatus::options()),
                SelectFilter::make('source')
                    ->options(fn (): array => Subscriber::query()
                        ->distinct()
                        ->orderBy('source')
                        ->pluck('source', 'source')
                        ->all()),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('confirm')
                        ->label('Mark confirmed')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalHeading('Mark selected subscribers as confirmed?')
                        ->modalDescription('They will start receiving newsletters. Use this after a manual signup or an import.')
                        ->modalSubmitActionLabel('Mark confirmed')
                        ->action(function (EloquentCollection $records): void {
                            $records->each->confirm();

                            Notification::make()
                                ->title('Subscribers confirmed')
                                ->body(self::count($records).' marked as confirmed.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('pending')
                        ->label('Mark pending')
                        ->icon('heroicon-o-clock')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalHeading('Require confirmation again?')
                        ->modalDescription('They return to pending and must open the confirmation link before receiving an issue.')
                        ->modalSubmitActionLabel('Mark pending')
                        ->action(function (EloquentCollection $records): void {
                            $records->each->markPending();

                            Notification::make()
                                ->title('Subscribers set to pending')
                                ->body(self::count($records).' moved back to pending.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('unsubscribe')
                        ->label('Unsubscribe')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Unsubscribe the selected subscribers?')
                        ->modalDescription('They stop receiving newsletters immediately. This is not a delete: the address is kept so a later signup starts from pending.')
                        ->modalSubmitActionLabel('Unsubscribe')
                        ->action(function (EloquentCollection $records): void {
                            $records->each->unsubscribe();

                            Notification::make()
                                ->title('Subscribers unsubscribed')
                                ->body(self::count($records).' unsubscribed.')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No subscribers yet')
            ->emptyStateDescription('The signup dialog on the site adds people here as pending until they confirm their email.')
            ->emptyStateIcon('heroicon-o-users');
    }

    private static function count(EloquentCollection $records): string
    {
        $count = $records->count();

        return $count.' '.($count === 1 ? 'subscriber' : 'subscribers');
    }
}
