<?php

namespace App\Filament\Resources\DemandManagementWaitlistResource\Pages;

use App\Filament\Resources\DemandManagementWaitlistResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditDemandManagementWaitlist extends EditRecord
{
    protected static string $resource = DemandManagementWaitlistResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DemandManagementWaitlistResource::configureDemographicsAction(Actions\Action::make('checkDemographics'))
                ->after(fn () => $this->refreshDemographicFields()),
            Actions\DeleteAction::make(),
        ];
    }

    /** Show the saved address and contacts without reloading the rest of the form. */
    protected function refreshDemographicFields(): void
    {
        $user = $this->record->user()->first();
        $address = $user?->address()->first();

        $this->data['full_address'] = $address ? trim($address->text . ' ' . $address->line . ' ' . $address->suburb) : null;
        $this->data['home_phone'] = $user?->homeContactPoint()->value('value');
        $this->data['mobile_phone'] = $user?->mobileContactPoint()->value('value');
        $this->data['email'] = $user?->emailContactPoint()->value('value');
    }
}
