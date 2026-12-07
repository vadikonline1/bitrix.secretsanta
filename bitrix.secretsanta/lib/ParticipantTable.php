<?php

namespace Bitrix\Secretsanta;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\BooleanField;
use Bitrix\Main\ORM\Fields\DateTimeField;
use Bitrix\Main\ORM\Fields\IntegerField;

class ParticipantTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'b_bitrix_secretsanta_participant';
    }

    public static function getMap(): array
    {
        return [
            new IntegerField('ID', ['primary' => true, 'autocomplete' => true]),
            new IntegerField('EVENT_ID', ['required' => true]),
            new IntegerField('USER_ID', ['required' => true]),
            new BooleanField('PARTICIPATES', ['values' => ['N', 'Y'], 'default' => 'Y']),
            new BooleanField('EVENT_NOTIFIED', ['values' => ['N', 'Y'], 'default' => 'N']),
            new DateTimeField('EVENT_NOTIFIED_AT'),
            new DateTimeField('CREATED_AT'),
            new DateTimeField('UPDATED_AT'),
        ];
    }
}
