<?php

define('SITE_ID', 's1');

class CEventType
{
    public static array $added = [];

    public static function GetList($filter = [])
    {
        return new class {
            private int $i = 0;

            public function Fetch()
            {
                if ($this->i++ === 0 && CEventType::$added !== []) {
                    return CEventType::$added[0];
                }

                return false;
            }
        };
    }

    public static function Add($fields)
    {
        self::$added[] = $fields;
        return 1;
    }

    public static function Delete($eventName)
    {
        self::$added = [];
        return true;
    }
}

class CEventMessage
{
    public static array $added = [];

    public static function GetList($by, $order, $filter = [])
    {
        return new class {
            private int $i = 0;

            public function Fetch()
            {
                if ($this->i++ === 0 && CEventMessage::$added !== []) {
                    return ['ID' => 1] + CEventMessage::$added[0];
                }

                return false;
            }
        };
    }

    public static function Add($fields)
    {
        self::$added[] = $fields;
        return 1;
    }

    public static function Delete($id)
    {
        self::$added = [];
        return true;
    }
}

class CSite
{
    public static function GetList($by, $order, $filter = [])
    {
        return new class {
            private int $i = 0;

            public function Fetch()
            {
                return $this->i++ === 0 ? ['LID' => 's1'] : false;
            }
        };
    }
}

require __DIR__.'/../lib/MailTemplates.php';

use Bitrix\Secretsanta\MailTemplates;

$tests = 0;
$failures = 0;

function mailCheck(bool $condition, string $label): void
{
    global $tests, $failures;
    $tests++;

    if ($condition) {
        echo "OK   ".$label."\n";
        return;
    }

    $failures++;
    echo "FAIL ".$label."\n";
}

$installed = MailTemplates::install();

mailCheck($installed === true, 'install returns true');
mailCheck(count(CEventType::$added) === 1, 'event type created once');
mailCheck(count(CEventMessage::$added) === 1, 'mail message created once');

$eventType = CEventType::$added[0] ?? [];
$message = CEventMessage::$added[0] ?? [];

mailCheck(($eventType['EVENT_NAME'] ?? '') === MailTemplates::EVENT_NAME, 'event type name');
mailCheck(($message['EVENT_NAME'] ?? '') === MailTemplates::EVENT_NAME, 'message event name');
mailCheck(($message['SUBJECT'] ?? '') === '#TITLE#', 'message subject macro');
mailCheck(($message['EMAIL_TO'] ?? '') === '#EMAIL_TO#', 'message recipient macro');
mailCheck(($message['BODY_TYPE'] ?? '') === 'text', 'message body is text');
mailCheck(str_contains((string) ($message['MESSAGE'] ?? ''), '#MESSAGE#'), 'message body macro');
mailCheck(str_contains((string) ($message['MESSAGE'] ?? ''), 'copie a notificării'), 'message footer');
mailCheck(MailTemplates::isInstalled() === true, 'isInstalled after install');

MailTemplates::install();
mailCheck(count(CEventType::$added) === 1, 'event type not duplicated');
mailCheck(count(CEventMessage::$added) === 1, 'mail message not duplicated');

MailTemplates::uninstall();
mailCheck(CEventType::$added === [], 'event type removed');
mailCheck(CEventMessage::$added === [], 'mail message removed');
mailCheck(MailTemplates::isInstalled() === false, 'isInstalled after uninstall');

echo "\n".($failures === 0 ? 'MAIL TEMPLATE TESTS PASSED' : $failures.' MAIL TEMPLATE TEST(S) FAILED')." (".$tests." checks)\n";
exit($failures === 0 ? 0 : 1);
