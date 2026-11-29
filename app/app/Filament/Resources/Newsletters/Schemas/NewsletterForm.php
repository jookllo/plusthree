<?php

namespace App\Filament\Resources\Newsletters\Schemas;

use App\Enums\NewsletterTemplate;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class NewsletterForm
{
    public static function configure(Schema $schema): Schema
    {
        $isFreeform = fn (Get $get): bool => in_array(
            $get('template'),
            [NewsletterTemplate::Freeform, NewsletterTemplate::Freeform->value],
            true,
        );

        $isDigest = fn (Get $get): bool => in_array(
            $get('template'),
            [NewsletterTemplate::Digest, NewsletterTemplate::Digest->value],
            true,
        );

        return $schema
            ->components([
                TextInput::make('subject')
                    ->required()
                    ->maxLength(200)
                    ->columnSpanFull()
                    ->helperText('The line in the inbox. Keep it specific: “Five roles closing this week”, not “Newsletter”.'),
                TextInput::make('preheader')
                    ->label('Preview line')
                    ->maxLength(200)
                    ->columnSpanFull()
                    ->helperText('The grey sentence next to the subject in most inboxes. Optional.'),
                Select::make('template')
                    ->options(NewsletterTemplate::options())
                    ->default(NewsletterTemplate::Digest->value)
                    ->required()
                    ->live()
                    ->columnSpanFull()
                    ->helperText('A digest is assembled from published content when you send. Freeform uses the body below.'),
                RichEditor::make('intro')
                    ->label('Intro note')
                    ->visible($isDigest)
                    ->columnSpanFull()
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'link'],
                        ['bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ])
                    ->helperText('A short note at the top of the digest. Optional.'),
                RichEditor::make('body')
                    ->label('Body')
                    ->visible($isFreeform)
                    ->required($isFreeform)
                    ->columnSpanFull()
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'link'],
                        ['h2', 'h3'],
                        ['bulletList', 'orderedList', 'blockquote'],
                        ['undo', 'redo'],
                    ]),
                Toggle::make('include_jobs')
                    ->label('Include open jobs')
                    ->default(true)
                    ->visible($isDigest),
                Toggle::make('include_articles')
                    ->label('Include latest articles')
                    ->default(true)
                    ->visible($isDigest),
                Toggle::make('include_events')
                    ->label('Include upcoming events')
                    ->default(true)
                    ->visible($isDigest),
            ]);
    }
}
