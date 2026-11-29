<?php

namespace App\Filament\Resources\Subscribers\Tables;

use App\Enums\SubscriberStatus;
use App\Models\Subscriber;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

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
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No subscribers yet')
            ->emptyStateDescription('The banner on the site adds people here as pending until they confirm their email.')
            ->emptyStateIcon('heroicon-o-users');
    }
}
