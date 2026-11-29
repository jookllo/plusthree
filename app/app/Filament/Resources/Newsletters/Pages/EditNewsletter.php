<?php

namespace App\Filament\Resources\Newsletters\Pages;

use App\Filament\Resources\Newsletters\NewsletterResource;
use App\Filament\Resources\Newsletters\Tables\NewslettersTable;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNewsletter extends EditRecord
{
    protected static string $resource = NewsletterResource::class;

    protected function getHeaderActions(): array
    {
        return [
            NewslettersTable::previewAction(),
            NewslettersTable::sendTestAction(),
            NewslettersTable::sendAction(),
            DeleteAction::make()
                ->visible(fn (): bool => $this->getRecord()->isDraft()),
        ];
    }
}
