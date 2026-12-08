<?php

declare(strict_types=1);

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $isAdmin = (bool) ($data['is_admin'] ?? false);
        $isEmailVerified = (bool) ($data['is_email_verified'] ?? false);

        unset($data['is_admin'], $data['is_email_verified']);

        $user = new User($data);
        $user->forceFill([
            'is_admin' => $isAdmin,
            'email_verified_at' => $isEmailVerified ? now() : null,
        ]);
        $user->save();

        return $user;
    }
}
