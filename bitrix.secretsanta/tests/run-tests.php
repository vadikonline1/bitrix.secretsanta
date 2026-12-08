<?php

require __DIR__.'/../lib/Draw.php';

use Bitrix\Secretsanta\Draw;

$tests = 0;
$failures = 0;

function check(bool $condition, string $label): void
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

check(Draw::assign([]) === [], 'empty list produces no assignments');
check(Draw::assign([10]) === [], 'one participant produces no assignments');
check(Draw::assign([10, 20, 30]) === [], 'odd number of participants produces no assignments');
check(Draw::assign([1, 2, 3, 4, 5]) === [], 'five participants produce no assignments');

$two = Draw::assign([10, 20]);
check(count($two) === 2, 'two participants produce two assignments');
check(($two[10] ?? 0) === 20 && ($two[20] ?? 0) === 10, 'two participants give to each other');

$four = Draw::assign([10, 20, 30, 40]);
check(count($four) === 4, 'four participants produce four assignments');
$mutualFour = true;
foreach ($four as $giver => $receiver) {
    if (($four[$receiver] ?? 0) !== $giver) {
        $mutualFour = false;
        break;
    }
}
check($mutualFour, 'four participants are split into mutual pairs');

$userIds = [1, 2, 3, 4, 5, 6, 7, 8, 9, 10];

for ($run = 0; $run < 100; $run++) {
    $assignments = Draw::assign($userIds);
    $receivers = array_values($assignments);

    $self = false;
    $mutual = true;
    foreach ($assignments as $giver => $receiver) {
        if ((int) $giver === (int) $receiver) {
            $self = true;
        }
        if (($assignments[$receiver] ?? 0) !== $giver) {
            $mutual = false;
        }
    }

    check(count($assignments) === count($userIds), 'run '.$run.': every participant has an assignment');
    check(! $self, 'run '.$run.': nobody is assigned to themselves');
    check(count(array_unique($receivers)) === count($userIds), 'run '.$run.': every participant receives exactly one gift');
    check($mutual, 'run '.$run.': every assignment is a mutual pair');
}

$different = false;
$first = Draw::assign($userIds);
for ($run = 0; $run < 20; $run++) {
    if (Draw::assign($userIds) !== $first) {
        $different = true;
        break;
    }
}
check($different, 'draw is randomized');

echo "\n".($failures === 0 ? 'ALL TESTS PASSED' : $failures.' TEST(S) FAILED')." (".$tests." checks)\n";
exit($failures === 0 ? 0 : 1);
