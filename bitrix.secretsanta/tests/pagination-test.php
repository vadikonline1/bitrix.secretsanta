<?php

namespace Bitrix\Main\Type {
    class Date extends \DateTime
    {
        public function __construct($date = null, $format = null)
        {
            parent::__construct($date ?: 'now');
        }
    }

    class DateTime extends \DateTime
    {
        public function __construct($date = null)
        {
            parent::__construct($date ?: 'now');
        }
    }
}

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
        public static function getConnection()
        {
            return new \FakeConnection();
        }
    }
}

namespace {
    require __DIR__.'/../lib/Settings.php';
    require __DIR__.'/../lib/Draw.php';
    require __DIR__.'/../lib/EventService.php';

    use Bitrix\Secretsanta\EventService;

    class FakeResult
    {
        public function fetchAll()
        {
            return array_fill(0, 17, ['ID' => 1]);
        }
    }

    class FakeConnection
    {
        public function queryScalar($sql)
        {
            return 37;
        }

        public function query($sql)
        {
            $GLOBALS['lastSql'] = $sql;

            return new FakeResult();
        }
    }

    $tests = 0;
    $failures = 0;

    function paginationCheck(bool $condition, string $label): void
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

    $result = EventService::participantsPage(1, 2, 20);

    paginationCheck($result['page'] === 2, 'page 2');
    paginationCheck($result['pages'] === 2, '37 rows produce 2 pages at 20 per page');
    paginationCheck($result['from'] === 21, 'page 2 starts at row 21');
    paginationCheck($result['to'] === 37, 'page 2 ends at row 37');
    paginationCheck(str_contains($GLOBALS['lastSql'], 'LIMIT 20, 20'), 'SQL uses LIMIT 20, 20');
    paginationCheck(str_contains($GLOBALS['lastSql'], 'ORDER BY PARTICIPATES DESC'), 'SQL orders by vote');

    echo "\n".($failures === 0 ? 'PAGINATION TESTS PASSED' : $failures.' PAGINATION TEST(S) FAILED')." (".$tests." checks)\n";
    exit($failures === 0 ? 0 : 1);
}
