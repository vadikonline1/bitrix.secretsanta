<?php

namespace Bitrix\Secretsanta;

class Permissions
{
    private static ?string $accessCache = null;

    public static function user(): ?\CUser
    {
        global $USER;

        return $USER instanceof \CUser ? $USER : null;
    }

    public static function userId(): int
    {
        return (int) (self::user()?->GetID() ?? 0);
    }

    public static function isAdmin(): bool
    {
        $user = self::user();

        if (! $user || ! $user->IsAuthorized()) {
            return false;
        }

        if ($user->IsAdmin()) {
            return true;
        }

        $groupId = Settings::adminGroupId();

        return $groupId > 0 && in_array($groupId, array_map('intval', $user->GetUserGroupArray()), true);
    }

    public static function canManageSettings(): bool
    {
        if (self::isAdmin()) {
            return true;
        }

        if (self::$accessCache !== null) {
            return self::$accessCache === 'settings';
        }

        $user = self::user();
        if (! $user || ! $user->IsAuthorized()) {
            return self::$accessCache = '';
        }

        $groupId = Settings::adminGroupId();
        $groups = array_map('intval', $user->GetUserGroupArray());
        $can = $groupId > 0 && in_array($groupId, $groups, true);

        if (! $can) {
            global $APPLICATION;
            if ($APPLICATION instanceof \CMain && $APPLICATION->GetGroupRight(Settings::MODULE_ID) >= 'S') {
                $can = true;
            }
        }

        return self::$accessCache = $can ? 'settings' : '';
    }

    public static function resetCache(): void
    {
        self::$accessCache = null;
    }
}
