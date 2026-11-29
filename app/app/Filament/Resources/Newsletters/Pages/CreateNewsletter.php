<?php

namespace App\Filament\Resources\Newsletters\Pages;

use App\Enums\NewsletterStatus;
use App\Filament\Resources\Newsletters\NewsletterResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNewsletter extends CreateRecord
{
    protected static string $resource = NewsletterResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();
        $data['status'] = NewsletterStatus::Draft->value;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return NewsletterResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
