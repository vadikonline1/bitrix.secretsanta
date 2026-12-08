<?php

namespace Bitrix\Secretsanta;

/**
 * Installs the mail event type and message template used for email copies of
 * the portal notifications. The template is per site and is idempotent.
 */
class MailTemplates
{
    public const EVENT_NAME = 'SECRETSANTA_NOTIFY';

    public static function install(): bool
    {
        if (! class_exists('CEventType') || ! class_exists('CEventMessage')) {
            return false;
        }

        try {
            $eventType = \CEventType::GetList(['EVENT_NAME' => self::EVENT_NAME]);
            if (! ($eventType && $eventType->Fetch())) {
                $eventTypeAdded = \CEventType::Add([
                    'EVENT_NAME' => self::EVENT_NAME,
                    'NAME' => 'Secret Santa - notificare',
                    'DESCRIPTION' => "TITLE - titlul notificării\nMESSAGE - textul notificării\nEMAIL_TO - adresa destinatarului",
                    'SORT' => 100,
                    'LID' => defined('SITE_ID') ? SITE_ID : 's1',
                ]);

                if (! $eventTypeAdded) {
                    return false;
                }
            }

            $ok = true;

            foreach (self::siteIds() as $siteId) {
                $existing = \CEventMessage::GetList('id', 'asc', [
                    'EVENT_NAME' => self::EVENT_NAME,
                    'LID' => $siteId,
                ]);

                if ($existing && $existing->Fetch()) {
                    continue;
                }

                $messageAdded = \CEventMessage::Add([
                    'EVENT_NAME' => self::EVENT_NAME,
                    'LID' => $siteId,
                    'ACTIVE' => 'Y',
                    'EMAIL_FROM' => '#DEFAULT_EMAIL_FROM#',
                    'EMAIL_TO' => '#EMAIL_TO#',
                    'SUBJECT' => '#TITLE#',
                    'BODY_TYPE' => 'text',
                    'MESSAGE' => "#MESSAGE#\n\n---\nAceasta este o copie a notificării din portal.\nSecret Santa",
                    'BCC' => '',
                    'CC' => '',
                    'REPLY_TO' => '',
                    'IN_REPLY_TO' => '',
                    'PRIORITY' => '',
                    'X_MAILER' => '',
                    'MSG_TYPE' => '',
                ]);

                if (! $messageAdded) {
                    $ok = false;
                }
            }

            return $ok;
        } catch (\Throwable $exception) {
            return false;
        }
    }

    public static function uninstall(): void
    {
        if (! class_exists('CEventMessage')) {
            return;
        }

        try {
            $messages = \CEventMessage::GetList('id', 'asc', ['EVENT_NAME' => self::EVENT_NAME]);
            while ($message = $messages->Fetch()) {
                \CEventMessage::Delete((int) $message['ID']);
            }
        } catch (\Throwable $exception) {
        }

        try {
            if (class_exists('CEventType')) {
                \CEventType::Delete(self::EVENT_NAME);
            }
        } catch (\Throwable $exception) {
        }
    }

    public static function isInstalled(): bool
    {
        if (! class_exists('CEventMessage')) {
            return false;
        }

        try {
            $messages = \CEventMessage::GetList('id', 'asc', ['EVENT_NAME' => self::EVENT_NAME]);

            return (bool) ($messages && $messages->Fetch());
        } catch (\Throwable $exception) {
            return false;
        }
    }

    /**
     * @return array<int,string>
     */
    private static function siteIds(): array
    {
        $sites = [];

        if (class_exists('CSite')) {
            try {
                $result = \CSite::GetList('sort', 'asc', ['ACTIVE' => 'Y']);
                while ($site = $result->Fetch()) {
                    $lid = (string) ($site['LID'] ?? '');
                    if ($lid !== '') {
                        $sites[] = $lid;
                    }
                }
            } catch (\Throwable $exception) {
            }
        }

        if ($sites === []) {
            $sites[] = defined('SITE_ID') ? (string) SITE_ID : 's1';
        }

        return array_values(array_unique($sites));
    }
}
