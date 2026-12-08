<?php

namespace App\Filament\Resources\Members\Pages;

use App\Models\Member;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use App\Filament\Resources\Members\MemberResource;

class EditMember extends EditRecord
{
    protected static string $resource = MemberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // The owner of a membership cannot be deleted (see MemberRequest::deleteRules()).
            DeleteAction::make()
                ->hidden(fn (Member $record): bool => $record->ownedMemberships()->exists()),
        ];
    }
}
