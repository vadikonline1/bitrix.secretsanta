<?php

namespace Bitrix\Secretsanta;

/**
 * Pure assignment algorithm. Kept free of Bitrix dependencies so it can be
 * tested outside a portal.
 */
class Draw
{
    /**
     * Each participant gives a gift to the next participant in a random cycle.
     * A single cycle guarantees that nobody is assigned to themselves and that
     * every participant gives and receives exactly one gift.
     *
     * @param  array<int,int|string>  $userIds
     * @return array<int,int> giver user id => receiver user id
     */
    public static function assign(array $userIds): array
    {
        $ids = [];
        foreach ($userIds as $userId) {
            $userId = (int) $userId;
            if ($userId > 0) {
                $ids[$userId] = $userId;
            }
        }
        $ids = array_values($ids);

        $count = count($ids);
        if ($count < 2) {
            return [];
        }

        $ids = self::shuffle($ids);
        $assignments = [];

        for ($index = 0; $index < $count; $index++) {
            $giver = $ids[$index];
            $receiver = $ids[($index + 1) % $count];
            $assignments[$giver] = $receiver;
        }

        return $assignments;
    }

    /**
     * Fisher-Yates with random_int, so the draw does not depend on mt_rand().
     *
     * @param  array<int,int>  $values
     * @return array<int,int>
     */
    public static function shuffle(array $values): array
    {
        $values = array_values($values);

        for ($index = count($values) - 1; $index > 0; $index--) {
            $swap = random_int(0, $index);
            $temporary = $values[$index];
            $values[$index] = $values[$swap];
            $values[$swap] = $temporary;
        }

        return $values;
    }
}
