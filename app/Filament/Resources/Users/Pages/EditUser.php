<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(function (): bool {
                    $record = $this->getRecord();

                    return $record->getKey() === Auth::id();
                }),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        if ($record instanceof User) {
            $data['is_admin'] = $record->isAdmin();
            $data['is_email_verified'] = $record->hasVerifiedEmail();
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        if (! $record instanceof User) {
            return parent::handleRecordUpdate($record, $data);
        }

        $isSelf = $record->getKey() === Auth::id();
        $isAdmin = $isSelf ? $record->isAdmin() : (bool) ($data['is_admin'] ?? false);
        $isEmailVerified = $isSelf ? $record->hasVerifiedEmail() : (bool) ($data['is_email_verified'] ?? false);

        unset($data['is_admin'], $data['is_email_verified']);

        if (! isset($data['password']) || ! is_string($data['password']) || $data['password'] === '') {
            unset($data['password']);
        }

        $record->fill($data);
        $record->forceFill([
            'is_admin' => $isAdmin,
            'email_verified_at' => $isEmailVerified
                ? ($record->email_verified_at ?? now())
                : null,
        ]);
        $record->save();

        return $record;
    }
}
