<?php

namespace Bitrix\Secretsanta {
    class EventService
    {
        public static function statusLabel(string $status): string
        {
            return $status === 'open' ? 'Înscriere deschisă' : $status;
        }

        public static function periodLabel(array $event): string
        {
            return '01.12.2026 – 09.12.2026, până la ora 23:59';
        }

        public static function dateString($value): string
        {
            return substr((string) $value, 0, 10);
        }

        public static function formatDate(?string $date): string
        {
            return $date ? date('d.m.Y', strtotime($date)) : '';
        }
    }

    class Notifier
    {
        public static function userName(array $user): string
        {
            return trim((string) ($user['NAME'] ?? '').' '.(string) ($user['LAST_NAME'] ?? ''));
        }

        public static function userDetails(array $user): string
        {
            return '';
        }
    }
}

namespace {
    function bitrix_sessid_post(): string
    {
        return '<input type="hidden" name="sessid" value="test">';
    }

    $tests = 0;
    $failures = 0;

    function renderCheck(bool $condition, string $label): void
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

    $event = [
        'ID' => 1,
        'EVENT_YEAR' => 2026,
        'TITLE' => 'Secret Santa - Anul 2026',
        'DESCRIPTION' => 'Descriere test',
        'REG_START' => '2026-12-01',
        'REG_END' => '2026-12-09',
        'REG_END_TIME' => '23:59',
        'EVENT_DATE' => '2026-12-11',
        'EVENT_DETAILS' => 'Detalii test',
        'BUDGET' => '300',
        'STATUS' => 'open',
    ];

    $viewData = [
        'EVENT' => $event,
        'STATE' => 'open',
        'PARTICIPANT' => null,
        'ASSIGNMENT' => null,
        'RECEIVER' => null,
        'COUNTS' => ['total' => 0, 'yes' => 0, 'no' => 0, 'assigned' => 0, 'notified' => 0],
        'MESSAGES' => [],
        'ERRORS' => [],
        'USER_NAME' => 'Test User',
        'USER_ID' => 1,
    ];

    $view = $viewData;
    unset($result);
    ob_start();
    require __DIR__.'/../public/_view.php';
    $htmlFromView = ob_get_clean();

    renderCheck(str_contains($htmlFromView, 'Secret Santa - Anul 2026'), 'view receives $view data');
    renderCheck(str_contains($htmlFromView, 'Particip'), 'view renders participate button');
    renderCheck(! str_contains($htmlFromView, 'Nu există eveniment'), 'view does not render empty state');

    $result = $viewData;
    unset($view);
    ob_start();
    require __DIR__.'/../public/_view.php';
    $htmlFromResult = ob_get_clean();

    renderCheck(str_contains($htmlFromResult, 'Secret Santa - Anul 2026'), 'view receives $result data');
    renderCheck(str_contains($htmlFromResult, 'Particip'), 'view renders participate button from $result');

    echo "\n".($failures === 0 ? 'VIEW TESTS PASSED' : $failures.' VIEW TEST(S) FAILED')." (".$tests." checks)\n";
    exit($failures === 0 ? 0 : 1);
}
