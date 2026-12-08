<?php

namespace Bitrix\Secretsanta;

/**
 * Pure assignment algorithm. Kept free of Bitrix dependencies so it can be
 * tested outside a portal.
 *
 * Participants are paired: with an even number of participants, each pair
 * exchanges gifts (A gives to B, B gives to A). An odd number of participants
 * cannot be paired and produces no assignments.
 */
class Draw
{
    /**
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
        if ($count < 2 || $count % 2 !== 0) {
            return [];
        }

        $ids = self::shuffle($ids);
        $assignments = [];

        for ($index = 0; $index < $count; $index += 2) {
            $first = $ids[$index];
            $second = $ids[$index + 1];
            $assignments[$first] = $second;
            $assignments[$second] = $first;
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
