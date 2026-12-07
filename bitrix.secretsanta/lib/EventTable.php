<?php

namespace Bitrix\Secretsanta;

use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DateField;
use Bitrix\Main\ORM\Fields\DateTimeField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;

class EventTable extends DataManager
{
    public static function getTableName(): string
    {
        return 'b_bitrix_secretsanta_event';
    }

    public static function getMap(): array
    {
        return [
            new IntegerField('ID', ['primary' => true, 'autocomplete' => true]),
            new IntegerField('EVENT_YEAR', ['required' => true]),
            new StringField('TITLE', ['required' => true, 'size' => 255]),
            new TextField('DESCRIPTION'),
            new DateField('REG_START', ['required' => true]),
            new DateField('REG_END', ['required' => true]),
            new StringField('REG_END_TIME', ['size' => 5, 'default' => '23:59']),
            new DateField('EVENT_DATE'),
            new TextField('EVENT_DETAILS'),
            new StringField('BUDGET', ['size' => 64]),
            new StringField('STATUS', ['size' => 16, 'default' => 'open']),
            new DateTimeField('DRAWN_AT'),
            new DateTimeField('CREATED_AT'),
            new DateTimeField('UPDATED_AT'),
        ];
    }
}
