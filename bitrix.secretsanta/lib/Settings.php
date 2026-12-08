<?php

namespace Bitrix\Secretsanta;

use Bitrix\Main\Config\Option;

class Settings
{
    public const MODULE_ID = 'bitrix.secretsanta';

    public static function get(string $key, string $default = ''): string
    {
        return (string) Option::get(self::MODULE_ID, $key, $default);
    }

    public static function getInt(string $key, int $default): int
    {
        $value = Option::get(self::MODULE_ID, $key, (string) $default);

        return $value === '' ? $default : (int) $value;
    }

    public static function save(array $values): void
    {
        foreach ($values as $key => $value) {
            Option::set(self::MODULE_ID, $key, (string) $value);
        }
    }

    public static function currentYear(): int
    {
        return (int) date('Y');
    }

    public static function adminGroupId(): int
    {
        return self::getInt('secretsanta_group_id', 0);
    }

    public static function autoDraw(): bool
    {
        return self::get('AUTO_DRAW', 'Y') !== 'N';
    }

    public static function notificationsEnabled(): bool
    {
        return self::get('NOTIFY_IM', 'Y') !== 'N';
    }

    public static function emailNotificationsEnabled(): bool
    {
        return self::get('NOTIFY_EMAIL', 'Y') !== 'N';
    }

    public static function eventNotifyTime(): string
    {
        $value = self::get('EVENT_NOTIFY_TIME', '09:00');

        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? $value : '09:00';
    }

    public static function publicUrl(): string
    {
        return '/secretsanta/';
    }
}
