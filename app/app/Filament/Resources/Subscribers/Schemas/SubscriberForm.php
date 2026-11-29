<?php

namespace App\Filament\Resources\Subscribers\Schemas;

use App\Enums\SubscriberStatus;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SubscriberForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(190)
                    ->unique(ignoreRecord: true)
                    ->helperText('The address that receives the newsletter.'),
                TextInput::make('name')
                    ->maxLength(120)
                    ->helperText('Optional. Helps when you meet a subscriber in person.'),
                Select::make('status')
                    ->options(SubscriberStatus::options())
                    ->required()
                    ->default(SubscriberStatus::Pending->value)
                    ->helperText('Only confirmed addresses receive an issue.'),
                TextInput::make('source')
                    ->disabled()
                    ->dehydrated(false)
                    ->placeholder('banner'),
            ]);
    }
}
