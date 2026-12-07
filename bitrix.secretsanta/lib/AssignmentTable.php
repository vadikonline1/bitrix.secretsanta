<?php

namespace Bitrix\Secretsanta;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\BooleanField;
use Bitrix\Main\ORM\Fields\DateTimeField;
use Bitrix\Main\ORM\Fields\IntegerField;

class AssignmentTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'b_bitrix_secretsanta_assignment';
    }

    public static function getMap(): array
    {
        return [
            new IntegerField('ID', ['primary' => true, 'autocomplete' => true]),
            new IntegerField('EVENT_ID', ['required' => true]),
            new IntegerField('GIVER_USER_ID', ['required' => true]),
            new IntegerField('RECEIVER_USER_ID', ['required' => true]),
            new BooleanField('NOTIFIED', ['values' => ['N', 'Y'], 'default' => 'N']),
            new DateTimeField('NOTIFIED_AT'),
            new DateTimeField('CREATED_AT'),
        ];
    }
}
