<?php

namespace App\Filament\Resources\Newsletters\Tables;

use App\Enums\NewsletterStatus;
use App\Enums\NewsletterTemplate;
use App\Models\Newsletter;
use App\Models\Subscriber;
use App\Support\NewsletterDelivery;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Throwable;

class NewslettersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('subject')
                    ->searchable()
                    ->weight('bold')
                    ->wrap()
                    ->description(fn (Newsletter $record): ?string => $record->preheader),
                TextColumn::make('template')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (NewsletterTemplate $state): string => $state->shortLabel()),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (NewsletterStatus $state): string => $state->label())
                    ->color(fn (NewsletterStatus $state): string => match ($state) {
                        NewsletterStatus::Draft => 'gray',
                        NewsletterStatus::Sending => 'warning',
                        NewsletterStatus::Sent => 'success',
                        NewsletterStatus::Failed => 'danger',
                    }),
                TextColumn::make('delivered_count')
                    ->label('Delivered')
                    ->description(fn (Newsletter $record): string => $record->recipients_count.' attempted')
                    ->sortable(),
                TextColumn::make('sent_at')
                    ->label('Sent')
                    ->dateTime('j M Y H:i')
                    ->timezone('Africa/Nairobi')
                    ->placeholder('Not sent')
                    ->sortable(),
                TextColumn::make('error')
                    ->label('Last error')
                    ->limit(60)
                    ->color('danger')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Newsletter $record): bool => $record->isDraft()),
                self::previewAction(),
                self::sendTestAction(),
                self::sendAction(),
                DeleteAction::make()
                    ->visible(fn (Newsletter $record): bool => $record->isDraft()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateHeading('No newsletters yet')
            ->emptyStateDescription('Write a digest of open roles, articles and events, or a freeform announcement.')
            ->emptyStateIcon('heroicon-o-newspaper');
    }

    public static function previewAction(): Action
    {
        return Action::make('preview')
            ->label('Preview')
            ->icon('heroicon-o-eye')
            ->color('gray')
            ->modalHeading(fn (Newsletter $record): string => $record->subject)
            ->modalContent(function (Newsletter $record): HtmlString {
                $subscriber = new Subscriber([
                    'email' => 'preview@example.com',
                    'token' => 'preview',
                ]);

                $html = view('emails.newsletter', [
                    'newsletter' => $record,
                    'subscriber' => $subscriber,
                    'sections' => $record->sections(),
                    'isTest' => true,
                ])->render();

                return new HtmlString(
                    '<iframe title="Newsletter preview" style="width:100%;height:70vh;border:1px solid #d9d9d3;background:#FBF7F0;" srcdoc="'.e($html).'"></iframe>'
                );
            })
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }

    public static function sendTestAction(): Action
    {
        return Action::make('send_test')
            ->label('Send test')
            ->icon('heroicon-o-paper-airplane')
            ->color('gray')
            ->visible(fn (): bool => ! config('newsletter.paused'))
            ->schema([
                TextInput::make('email')
                    ->label('Send to')
                    ->email()
                    ->required()
                    ->default(fn (): ?string => config('newsletter.test_address'))
                    ->helperText('One copy, marked as a test. Nothing is recorded as a subscriber.'),
            ])
            ->action(function (Newsletter $record, array $data): void {
                try {
                    NewsletterDelivery::sendTest($record, $data['email']);

                    Notification::make()
                        ->title('Test sent')
                        ->body('Sent to '.$data['email'].' through the configured mailer.')
                        ->success()
                        ->send();
                } catch (Throwable $exception) {
                    report($exception);

                    Notification::make()
                        ->title('Test could not be sent')
                        ->body(mb_substr($exception->getMessage(), 0, 250))
                        ->danger()
                        ->persistent()
                        ->send();
                }
            });
    }

    public static function sendAction(): Action
    {
        return Action::make('send')
            ->label('Send to subscribers')
            ->icon('heroicon-o-paper-airplane')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Send this newsletter?')
            ->modalDescription(fn (Newsletter $record): string => $record->confirmedCount()
                .' confirmed '.($record->confirmedCount() === 1 ? 'subscriber' : 'subscribers')
                .' will receive it. Sending cannot be undone.')
            ->modalSubmitActionLabel('Send now')
            ->visible(fn (Newsletter $record): bool => $record->isDraft() && config('newsletter.allow_real_sends') && ! config('newsletter.paused'))
            ->action(function (Newsletter $record): void {
                try {
                    $result = NewsletterDelivery::sendToSubscribers($record);

                    Notification::make()
                        ->title('Newsletter sent')
                        ->body('Delivered to '.$result['sent'].' '.($result['sent'] === 1 ? 'subscriber' : 'subscribers').'.'
                            .($result['failed'] > 0 ? ' '.$result['failed'].' failed.' : ''))
                        ->success()
                        ->send();
                } catch (Throwable $exception) {
                    report($exception);

                    Notification::make()
                        ->title('Newsletter could not be sent')
                        ->body(mb_substr($exception->getMessage(), 0, 250))
                        ->danger()
                        ->persistent()
                        ->send();
                }

                $record->refresh();
            });
    }
}
