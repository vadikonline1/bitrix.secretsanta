<?php

require_once $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Loader;
use Bitrix\Secretsanta\EventService;
use Bitrix\Secretsanta\Notifier;
use Bitrix\Secretsanta\Schema;
use Bitrix\Secretsanta\Settings;

Loader::includeModule('bitrix.secretsanta');

try {
    Schema::migrate();
} catch (\Throwable $exception) {
    // Never block the public page.
}

global $USER;

if (! $USER->IsAuthorized()) {
    LocalRedirect('/auth/?backurl='.urlencode($APPLICATION->GetCurPageParam()));
    exit;
}

$userId = (int) $USER->GetID();
$messages = [];
$errors = [];

if (! empty($_SESSION['SECRETSANTA_FLASH']) && is_array($_SESSION['SECRETSANTA_FLASH'])) {
    $flash = $_SESSION['SECRETSANTA_FLASH'];
    unset($_SESSION['SECRETSANTA_FLASH']);

    if (($flash['type'] ?? '') === 'error') {
        $errors[] = (string) ($flash['message'] ?? '');
    } else {
        $messages[] = (string) ($flash['message'] ?? '');
    }
}

$year = (int) ($_GET['year'] ?? 0);
try {
    $event = $year > 0 ? EventService::forYear($year) : EventService::findCurrent();
} catch (\Throwable $exception) {
    $event = null;
    $errors[] = 'Evenimentul nu a putut fi încărcat. Contactați administratorul.';
}

if (! $event && $year <= 0) {
    try {
        $event = EventService::ensureYear(Settings::currentYear());
    } catch (\Throwable $exception) {
        $errors[] = 'Evenimentul nu a putut fi încărcat. Contactați administratorul.';
    }
}

if ($year > 0 && ! $event) {
    $errors[] = 'Nu există un eveniment Secret Santa pentru anul '.$year.'.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ! empty($_POST['ss_action'])) {
    if (! check_bitrix_sessid()) {
        $errors[] = 'Sesiunea a expirat. Reîncărcați pagina.';
    } elseif (! $event) {
        $errors[] = 'Evenimentul nu este disponibil.';
    } else {
        $action = is_string($_POST['ss_action']) ? $_POST['ss_action'] : '';

        if (in_array($action, ['participate', 'decline'], true)) {
            try {
                $result = EventService::setParticipant(
                    (int) $event['ID'],
                    $userId,
                    $action === 'participate' ? 'Y' : 'N'
                );
            } catch (\Throwable $exception) {
                $result = [
                    'ok' => false,
                    'message' => 'Răspunsul nu a putut fi salvat. Încercați din nou.',
                ];
            }

            $_SESSION['SECRETSANTA_FLASH'] = [
                'type' => $result['ok'] ? 'ok' : 'error',
                'message' => $result['message'],
            ];

            LocalRedirect($APPLICATION->GetCurPageParam('', ['ss_action', 'sessid']));
            exit;
        }

        $errors[] = 'Acțiune necunoscută.';
    }
}

$state = 'none';
$participant = null;
$assignment = null;
$receiver = null;
$counts = ['total' => 0, 'yes' => 0, 'no' => 0, 'assigned' => 0, 'notified' => 0];

if ($event) {
    try {
        $state = EventService::state($event);
        $participant = $userId > 0
            ? EventService::participantForUser((int) $event['ID'], $userId)
            : null;
        $assignment = $state === 'drawn'
            ? EventService::assignmentForUser((int) $event['ID'], $userId)
            : null;
        $receiver = $assignment ? Notifier::user((int) $assignment['RECEIVER_USER_ID']) : null;
        $counts = EventService::counts((int) $event['ID']);
    } catch (\Throwable $exception) {
        $event = null;
        $errors[] = 'Datele evenimentului nu au putut fi încărcate. Contactați administratorul.';
    }
}

$result = [
    'EVENT' => $event,
    'STATE' => $state,
    'PARTICIPANT' => $participant,
    'ASSIGNMENT' => $assignment,
    'RECEIVER' => $receiver,
    'COUNTS' => $counts,
    'MESSAGES' => $messages,
    'ERRORS' => $errors,
    'USER_NAME' => Notifier::userName(Notifier::user($userId)),
    'USER_ID' => $userId,
];

$APPLICATION->SetTitle($event ? (string) $event['TITLE'] : 'Secret Santa');
$publicCss = @file_get_contents(__DIR__.'/style.css') ?: '';

require $_SERVER['DOCUMENT_ROOT'].'/bitrix/header.php';
echo '<style>'.$publicCss.'</style>';
require __DIR__.'/_view.php';
require $_SERVER['DOCUMENT_ROOT'].'/bitrix/footer.php';
