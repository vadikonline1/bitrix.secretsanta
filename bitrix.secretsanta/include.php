<?php

use Bitrix\Main\Loader;

$module_id = 'bitrix.secretsanta';

global $MODULE_ID, $MODULE_VERSION, $MODULE_VERSION_DATE, $MODULE_NAME, $MODULE_DESCRIPTION, $PARTNER_NAME, $PARTNER_URI;

$MODULE_ID = 'bitrix.secretsanta';
$MODULE_VERSION = '1.3.0';
$MODULE_VERSION_DATE = '2026-12-08';
$MODULE_NAME = 'Secret Santa';
$MODULE_DESCRIPTION = 'Secret Santa: vot public, repartizare automată în perechi și notificări.';
$PARTNER_NAME = 'vadikonline1';
$PARTNER_URI = 'https://github.com/vadikonline1/bitrix.secretsanta/';

Loader::registerAutoLoadClasses($module_id, [
    'Bitrix\Secretsanta\Agent' => 'lib/Agent.php',
    'Bitrix\Secretsanta\AssignmentTable' => 'lib/AssignmentTable.php',
    'Bitrix\Secretsanta\Draw' => 'lib/Draw.php',
    'Bitrix\Secretsanta\EventService' => 'lib/EventService.php',
    'Bitrix\Secretsanta\EventTable' => 'lib/EventTable.php',
    'Bitrix\Secretsanta\MailTemplates' => 'lib/MailTemplates.php',
    'Bitrix\Secretsanta\Notifier' => 'lib/Notifier.php',
    'Bitrix\Secretsanta\ParticipantTable' => 'lib/ParticipantTable.php',
    'Bitrix\Secretsanta\Permissions' => 'lib/Permissions.php',
    'Bitrix\Secretsanta\Schema' => 'lib/Schema.php',
    'Bitrix\Secretsanta\Settings' => 'lib/Settings.php',
]);
