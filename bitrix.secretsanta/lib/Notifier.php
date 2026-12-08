<?php

namespace Bitrix\Secretsanta;

use Bitrix\Main\Application;
use Bitrix\Main\Config\Option;
use Bitrix\Main\Loader;

/**
 * Portal notifications through the standard IM notification service (which
 * also drives mobile push) plus a live Pull event.
 */
class Notifier
{
    private static ?bool $mailTemplatesReady = null;

    public static function notifyUser(int $userId, string $title, string $message, string $tag): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $delivered = false;
        $emailDelivered = false;

        try {
            if (Loader::includeModule('im') && class_exists('\CIMNotify')) {
                $fields = [
                    'TO_USER_ID' => $userId,
                    'FROM_USER_ID' => 0,
                    'NOTIFY_TYPE' => defined('IM_NOTIFY_SYSTEM') ? IM_NOTIFY_SYSTEM : 4,
                    'NOTIFY_MODULE' => Settings::MODULE_ID,
                    'NOTIFY_TAG' => $tag,
                    'NOTIFY_TITLE' => $title,
                    'NOTIFY_MESSAGE' => $message,
                    'NOTIFY_MESSAGE_OUT' => $message,
                ];

                $result = \CIMNotify::Add($fields);
                if (is_numeric($result) && (int) $result > 0) {
                    $delivered = true;
                }

                self::log('im', 'user='.$userId.' result='.(is_scalar($result) ? (string) $result : gettype($result)));
            }
        } catch (\Throwable $exception) {
            self::log('im-error', 'user='.$userId.' '.$exception->getMessage());
        }

        try {
            if (Loader::includeModule('pull') && class_exists('\CPullStack')) {
                \CPullStack::AddByUser($userId, [
                    'module_id' => Settings::MODULE_ID,
                    'command' => 'secretsanta_notify',
                    'params' => [
                        'title' => $title,
                        'message' => $message,
                        'tag' => $tag,
                    ],
                ]);
            }
        } catch (\Throwable $exception) {
            self::log('pull-error', 'user='.$userId.' '.$exception->getMessage());
        }

        try {
            $emailDelivered = self::sendEmail($userId, $title, $message);
        } catch (\Throwable $exception) {
            self::log('email-error', 'user='.$userId.' '.$exception->getMessage());
        }

        return $delivered || $emailDelivered;
    }

    private static function sendEmail(int $userId, string $title, string $message): bool
    {
        if (! Settings::emailNotificationsEnabled()) {
            return false;
        }

        $user = self::user($userId);
        $email = trim((string) ($user['EMAIL'] ?? ''));

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::log('email-skip', 'user='.$userId.' no valid email');
            return false;
        }

        if (! class_exists('\CEvent')) {
            self::log('email-skip', 'user='.$userId.' CEvent missing');
            return false;
        }

        $siteId = (string) ($user['LID'] ?? '');
        if ($siteId === '') {
            $siteId = defined('SITE_ID') ? (string) SITE_ID : 's1';
        }

        $fields = [
            'TITLE' => self::plainText($title),
            'MESSAGE' => self::plainText($message),
            'EMAIL_TO' => $email,
        ];

        try {
            if (self::$mailTemplatesReady === null) {
                self::$mailTemplatesReady = MailTemplates::isInstalled();
            }
            if (! self::$mailTemplatesReady) {
                self::$mailTemplatesReady = MailTemplates::install();
            }

            $eventId = \CEvent::Send(MailTemplates::EVENT_NAME, $siteId, $fields, 'Y');
            if (! $eventId) {
                MailTemplates::install();
                $eventId = \CEvent::Send(MailTemplates::EVENT_NAME, $siteId, $fields, 'Y');
            }

            self::log('email', 'user='.$userId.' event='.(is_scalar($eventId) ? (string) $eventId : '?'));

            return (bool) $eventId;
        } catch (\Throwable $exception) {
            self::log('email-error', 'user='.$userId.' '.$exception->getMessage());
            return false;
        }
    }

    private static function plainText(string $message): string
    {
        $message = preg_replace('/\[URL=([^\]]+)\](.*?)\[\/URL\]/is', '$2: $1', $message) ?? $message;
        $message = preg_replace('/\[\/?[A-Z]+\]/i', '', $message) ?? $message;

        return trim(strip_tags($message));
    }

    /**
     * "You are the Secret Santa of X" notification.
     */
    public static function assignment(array $event, array $assignment, array $giver, array $receiver): bool
    {
        $giverName = self::userName($giver);
        $receiverName = self::userName($receiver);
        $title = (string) ($event['TITLE'] ?? 'Secret Santa');

        $lines = [];
        $lines[] = 'Bună, '.$giverName.'!';
        $lines[] = 'Ai fost înscris(ă) la [B]'.$title.'[/B].';
        $lines[] = 'Persoana căreia îi oferi un cadou în secret este: [B]'.$receiverName.'[/B].';

        $details = self::userDetails($receiver);
        if ($details !== '') {
            $lines[] = $details;
        }

        $budget = trim((string) ($event['BUDGET'] ?? ''));
        if ($budget !== '') {
            $lines[] = 'Buget recomandat: '.$budget.'.';
        }

        $description = trim((string) ($event['DESCRIPTION'] ?? ''));
        if ($description !== '') {
            $lines[] = $description;
        }

        $eventDate = EventService::dateString($event['EVENT_DATE'] ?? '');
        if ($eventDate !== '') {
            $line = 'Ziua evenimentului: '.EventService::formatDate($eventDate).'.';
            $eventDetails = trim((string) ($event['EVENT_DETAILS'] ?? ''));
            if ($eventDetails !== '') {
                $line .= ' '.$eventDetails;
            }
            $lines[] = $line;
        }

        $lines[] = '[URL='.self::eventUrl($event).']Deschide pagina Secret Santa[/URL]';

        return self::notifyUser(
            (int) ($giver['ID'] ?? 0),
            $title,
            implode("\n\n", $lines),
            'SECRETSANTA|ASSIGNMENT|'.(int) ($event['ID'] ?? 0).'|'.(int) ($giver['ID'] ?? 0)
        );
    }

    /**
     * Event-day notification: the free-text details entered by the admin
     * (date, time, location, other instructions).
     */
    public static function eventDay(array $event, array $participant, ?array $receiver): bool
    {
        $user = self::user((int) ($participant['USER_ID'] ?? 0));
        $title = (string) ($event['TITLE'] ?? 'Secret Santa');

        $lines = [];
        $lines[] = 'Bună, '.self::userName($user).'!';
        $lines[] = 'A sosit ziua evenimentului [B]'.$title.'[/B].';

        $eventDetails = trim((string) ($event['EVENT_DETAILS'] ?? ''));
        $lines[] = $eventDetails !== ''
            ? $eventDetails
            : 'Detaliile evenimentului (data, ora și locația) nu au fost completate. Contactați organizatorul.';

        if ($receiver) {
            $lines[] = 'Cadoul tău secret este pentru: [B]'.self::userName($receiver).'[/B].';
        }

        $lines[] = '[URL='.self::eventUrl($event).']Deschide pagina Secret Santa[/URL]';

        return self::notifyUser(
            (int) ($user['ID'] ?? 0),
            'Secret Santa - ziua evenimentului',
            implode("\n\n", $lines),
            'SECRETSANTA|EVENT|'.(int) ($event['ID'] ?? 0).'|'.(int) ($user['ID'] ?? 0)
        );
    }

    public static function adminAlert(string $title, string $message): void
    {
        $recipients = [1];
        $groupId = Settings::adminGroupId();

        if ($groupId > 0) {
            try {
                $users = \CGroup::GetGroupUser($groupId);
                if (is_array($users)) {
                    foreach ($users as $userId) {
                        $recipients[] = (int) $userId;
                    }
                }
            } catch (\Throwable $exception) {
                self::log('admin-group-error', $exception->getMessage());
            }
        }

        $recipients = array_values(array_unique(array_filter($recipients)));

        foreach ($recipients as $userId) {
            self::notifyUser(
                (int) $userId,
                $title,
                $message,
                'SECRETSANTA|ADMIN|'.md5($title.'|'.$message.'|'.date('Y-m-d H:i'))
            );
        }

        self::log('admin-alert', $title.' -> '.implode(',', $recipients));
    }

    /**
     * @return array{ok:bool,report:string}
     */
    public static function test(int $userId): array
    {
        $ok = self::notifyUser(
            $userId,
            'Test Secret Santa',
            'Notificare de test trimisă la '.date('d.m.Y H:i').'. Dacă vezi acest mesaj, notificările funcționează.',
            'SECRETSANTA|TEST|'.time()
        );

        return ['ok' => $ok, 'report' => self::lastLog()];
    }

    public static function user(int $userId): array
    {
        $userId = (int) $userId;

        if ($userId <= 0) {
            return ['ID' => 0, 'NAME' => 'Utilizator', 'LAST_NAME' => 'necunoscut', 'DELETED' => 'Y'];
        }

        try {
            $row = \CUser::GetByID($userId)->Fetch();
        } catch (\Throwable $exception) {
            $row = false;
        }

        if (! $row) {
            return [
                'ID' => $userId,
                'NAME' => 'Utilizator',
                'LAST_NAME' => '#'.$userId,
                'DELETED' => 'Y',
            ];
        }

        $row['ID'] = (int) $row['ID'];

        return $row;
    }

    public static function userName(array $user): string
    {
        $name = trim((string) ($user['NAME'] ?? '').' '.(string) ($user['LAST_NAME'] ?? ''));
        if ($name === '') {
            $name = trim((string) ($user['LOGIN'] ?? ''));
        }
        if ($name === '') {
            $name = 'Utilizator #'.(int) ($user['ID'] ?? 0);
        }

        return $name;
    }

    public static function userDetails(array $user): string
    {
        $parts = [];

        $position = trim((string) ($user['WORK_POSITION'] ?? ''));
        if ($position !== '') {
            $parts[] = 'Funcție: '.$position.'.';
        }

        return implode(' ', $parts);
    }

    public static function eventUrl(array $event): string
    {
        $year = (int) ($event['EVENT_YEAR'] ?? 0);
        $url = self::baseUrl().Settings::publicUrl();

        return $year > 0 ? $url.'?year='.$year : $url;
    }

    public static function baseUrl(): string
    {
        try {
            $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
            if ($host !== '') {
                $host = preg_replace('/:(443|80)$/', '', $host) ?? $host;
                $https = (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['SERVER_PORT'] ?? '') === '443');

                return ($https ? 'https' : 'http').'://'.$host;
            }
        } catch (\Throwable $exception) {
        }

        try {
            $connection = Application::getConnection();
            $row = $connection->query(
                "SELECT SERVER_NAME, DIR, DEF FROM b_lang WHERE ACTIVE = 'Y' AND SERVER_NAME <> '' ORDER BY DEF DESC, SORT ASC"
            )->fetch();

            if ($row && (string) $row['SERVER_NAME'] !== '') {
                $dir = rtrim((string) ($row['DIR'] ?? '/'), '/');
                $https = \Bitrix\Main\Context::getCurrent()->getRequest()->isHttps();

                return ($https ? 'https' : 'http').'://'.$row['SERVER_NAME'].$dir;
            }
        } catch (\Throwable $exception) {
        }

        return '';
    }

    public static function log(string $stage, string $detail): void
    {
        try {
            $entry = date('Y-m-d H:i:s').' '.$stage.' '.substr(preg_replace('/\s+/', ' ', $detail) ?? '', 0, 300);
            $log = (string) Option::get(Settings::MODULE_ID, 'NOTIFY_LOG', '');
            $lines = array_values(array_filter(explode("\n", $log)));
            $lines[] = $entry;
            $lines = array_slice($lines, -100);
            Option::set(Settings::MODULE_ID, 'NOTIFY_LOG', implode("\n", $lines));
        } catch (\Throwable $exception) {
        }
    }

    public static function lastLog(): string
    {
        return (string) Option::get(Settings::MODULE_ID, 'NOTIFY_LOG', '');
    }
}
