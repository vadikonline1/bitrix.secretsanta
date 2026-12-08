<?php

namespace Bitrix\Main\Config {
    class Option
    {
        public static function get($module, $key, $default = '')
        {
            return $default;
        }

        public static function set($module, $key, $value)
        {
        }
    }
}

namespace Bitrix\Main {
    class Application
    {
    }

    class Loader
    {
        public static function includeModule($module)
        {
            return false;
        }
    }
}

namespace Bitrix\Secretsanta {
    class MailTemplates
    {
        public const EVENT_NAME = 'SECRETSANTA_NOTIFY';

        public static function isInstalled(): bool
        {
            return true;
        }

        public static function install(): bool
        {
            return true;
        }
    }
}

namespace {
    class CUser
    {
        public static function GetByID($id)
        {
            return new class {
                public function Fetch()
                {
                    return [
                        'ID' => 5,
                        'NAME' => 'Ion',
                        'LAST_NAME' => 'Popescu',
                        'EMAIL' => 'ion@example.com',
                        'LID' => 's1',
                    ];
                }
            };
        }
    }

    class CEvent
    {
        public static array $sent = [];

        public static function Send($event, $lid, $fields, $immediate = 'N')
        {
            self::$sent[] = [
                'event' => $event,
                'lid' => $lid,
                'fields' => $fields,
                'immediate' => $immediate,
            ];

            return 123;
        }
    }

    require __DIR__.'/../lib/Settings.php';
    require __DIR__.'/../lib/Notifier.php';

    use Bitrix\Secretsanta\Notifier;

    $tests = 0;
    $failures = 0;

    function notifierCheck(bool $condition, string $label): void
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

    $method = new \ReflectionMethod(Notifier::class, 'plainText');
    $method->setAccessible(true);

    $plain = $method->invoke(null, 'Bună [B]Ion[/B]! [URL=https://example.com]Deschide[/URL]');

    notifierCheck($plain === 'Bună Ion! Deschide: https://example.com', 'BBCode is converted to plain email text');
    notifierCheck(! str_contains($plain, '[B]'), 'bold BBCode removed');
    notifierCheck(! str_contains($plain, '[URL='), 'URL BBCode converted');

    $emailMethod = new \ReflectionMethod(Notifier::class, 'sendEmail');
    $emailMethod->setAccessible(true);

    $emailSent = $emailMethod->invoke(
        null,
        5,
        'Titlu [B]test[/B]',
        'Mesaj [B]bold[/B] [URL=https://example.com]link[/URL]'
    );

    notifierCheck($emailSent === true, 'email send returns true');
    notifierCheck((CEvent::$sent[0]['event'] ?? '') === 'SECRETSANTA_NOTIFY', 'email event name');
    notifierCheck((CEvent::$sent[0]['lid'] ?? '') === 's1', 'email site id');
    notifierCheck((CEvent::$sent[0]['fields']['EMAIL_TO'] ?? '') === 'ion@example.com', 'email recipient');
    notifierCheck((CEvent::$sent[0]['fields']['TITLE'] ?? '') === 'Titlu test', 'email subject is plain');
    notifierCheck(
        (CEvent::$sent[0]['fields']['MESSAGE'] ?? '') === 'Mesaj bold link: https://example.com',
        'email body is plain'
    );

    echo "\n".($failures === 0 ? 'NOTIFIER TESTS PASSED' : $failures.' NOTIFIER TEST(S) FAILED')." (".$tests." checks)\n";
    exit($failures === 0 ? 0 : 1);
}
