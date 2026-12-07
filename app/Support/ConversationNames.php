<?php

namespace App\Support;

use App\Models\User;

class ConversationNames
{
    public const EMAIL_PATTERN = '/[^\s<>]+@[^\s<>]+/u';

    public static function filipinoName(int $number): string
    {
        $first = ['Miguel', 'Sofia', 'Gabriel', 'Isabella', 'Joshua', 'Andrea', 'Paolo', 'Camille', 'Rafael', 'Bianca'];
        $last = ['Santos', 'Reyes', 'Cruz', 'Garcia', 'Mendoza', 'Ramos', 'Torres', 'Flores', 'Villanueva', 'Castillo'];
        $position = $number - 1;

        return $first[$position % 10].' '.$last[intdiv($position, 10) % 10];
    }

    public static function sample(int $ownerId, int $renterId): array
    {
        $ownerName = self::filipinoName($ownerId);
        $renterName = self::filipinoName($renterId);

        return [
            $ownerId => $ownerName,
            $renterId => $renterName === $ownerName ? self::filipinoName($renterId + 1) : $renterName,
        ];
    }

    public static function display(User $user): string
    {
        return self::withoutEmail($user->chat_display_name)
            ?? self::withoutEmail($user->google_display_name)
            ?? self::withoutEmail($user->name)
            ?? __('Lendly member');
    }

    public static function withoutEmail(?string $name): ?string
    {
        $name = trim(preg_replace(self::EMAIL_PATTERN, '', $name ?? '') ?? '');

        return $name !== '' ? $name : null;
    }
}
