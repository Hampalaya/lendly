<?php

namespace App\Support;

use App\Models\User;

class ConversationNames
{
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

    public static function display(User $user, ?array $sampleNames = null): string
    {
        if (isset($sampleNames[$user->id])) {
            return $sampleNames[$user->id];
        }

        $name = trim(preg_replace('/[^\s<>]+@[^\s<>]+/u', '', $user->name) ?? '');

        return $name !== '' ? $name : __('Lendly member');
    }
}
