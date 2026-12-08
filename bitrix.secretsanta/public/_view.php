<?php

use Bitrix\Secretsanta\EventService;
use Bitrix\Secretsanta\Notifier;

$result = $result ?? $view ?? [];
$event = $result['EVENT'] ?? null;
$state = (string) ($result['STATE'] ?? 'none');
$participant = $result['PARTICIPANT'] ?? null;
$assignment = $result['ASSIGNMENT'] ?? null;
$receiver = $result['RECEIVER'] ?? null;
$counts = $result['COUNTS'] ?? ['total' => 0, 'yes' => 0, 'no' => 0, 'assigned' => 0, 'notified' => 0];
$messages = $result['MESSAGES'] ?? [];
$errors = $result['ERRORS'] ?? [];
$userName = (string) ($result['USER_NAME'] ?? '');

$h = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$nl = static fn ($value): string => nl2br(htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));

$currentYes = $participant && (string) $participant['PARTICIPATES'] === 'Y';
$currentNo = $participant && (string) $participant['PARTICIPATES'] === 'N';
$eventDate = $event ? EventService::dateString($event['EVENT_DATE'] ?? '') : '';
$eventDetails = $event ? trim((string) ($event['EVENT_DETAILS'] ?? '')) : '';
$description = $event ? trim((string) ($event['DESCRIPTION'] ?? '')) : '';
$year = $event ? (int) $event['EVENT_YEAR'] : 0;
?>
<div class="ssp">
    <div class="ssp-hero">
        <div class="ssp-hero-top">
            <span class="ssp-kicker">Secret Santa<?= $year > 0 ? ' · '.$year : '' ?></span>
            <?php if ($event): ?>
                <span class="ssp-status <?= $h($state) ?>"><?= $h(EventService::statusLabel($state)) ?></span>
            <?php endif; ?>
        </div>
        <h1><?= $h($event['TITLE'] ?? 'Secret Santa') ?></h1>
        <?php if ($event): ?>
            <p class="ssp-lead">
                Înscrie-te în perioada <b><?= $h(EventService::periodLabel($event)) ?></b>.
                După închidere, sistemul extrage automat persoana căreia îi oferi un cadou în secret.
            </p>
        <?php else: ?>
            <p class="ssp-lead">Evenimentul nu este configurat încă.</p>
        <?php endif; ?>
    </div>

    <?php foreach ($messages as $message): ?>
        <div class="ssp-alert ok"><?= $h($message) ?></div>
    <?php endforeach; ?>
    <?php foreach ($errors as $error): ?>
        <div class="ssp-alert err"><?= $h($error) ?></div>
    <?php endforeach; ?>

    <?php if (! $event): ?>
        <div class="ssp-card">
            <h2>Nu există eveniment</h2>
            <p>Administratorul nu a configurat încă un eveniment Secret Santa. Reveniți mai târziu.</p>
        </div>
    <?php else: ?>
        <div class="ssp-summary">
            <div class="ssp-summary-item">
                <span class="ssp-summary-label">Perioada de înscriere</span>
                <span class="ssp-summary-value"><?= $h(EventService::periodLabel($event)) ?></span>
            </div>
            <div class="ssp-summary-item">
                <span class="ssp-summary-label">Participanți înscriși</span>
                <span class="ssp-summary-value"><?= (int) $counts['yes'] ?></span>
            </div>
            <div class="ssp-summary-item">
                <span class="ssp-summary-label">Ziua evenimentului</span>
                <span class="ssp-summary-value"><?= $eventDate !== '' ? $h(EventService::formatDate($eventDate)) : 'se anunță' ?></span>
            </div>
        </div>

        <?php if ($state === 'open'): ?>
            <div class="ssp-card ssp-choice-card">
                <div class="ssp-card-head">
                    <div>
                        <h2>Alegerea ta</h2>
                        <p class="ssp-muted">Salut, <?= $h($userName) ?>. Poți schimba răspunsul oricând până la finalul perioadei de înscriere.</p>
                    </div>
                    <?php if ($currentYes): ?>
                        <span class="ssp-pill yes">Participi</span>
                    <?php elseif ($currentNo): ?>
                        <span class="ssp-pill no">Nu participi</span>
                    <?php else: ?>
                        <span class="ssp-pill none">Fără răspuns</span>
                    <?php endif; ?>
                </div>

                <form method="post" class="ssp-choice-form">
                    <?= bitrix_sessid_post() ?>
                    <button class="ssp-btn primary <?= $currentYes ? 'selected' : '' ?>" type="submit" name="ss_action" value="participate">
                        Particip
                    </button>
                    <button class="ssp-btn <?= $currentNo ? 'selected' : '' ?>" type="submit" name="ss_action" value="decline">
                        Nu particip
                    </button>
                </form>

                <p class="ssp-note">
                    Dacă alegi „Particip”, vei primi pe portal numele persoanei căreia îi oferi un cadou
                    în ziua următoare după închiderea înscrierilor.
                </p>
            </div>
        <?php elseif ($state === 'upcoming'): ?>
            <div class="ssp-card">
                <h2>Înscrierea nu a început încă</h2>
                <p>Te poți înscrie începând cu <b><?= $h(EventService::formatDate(EventService::dateString($event['REG_START']))) ?></b>.</p>
                <?php if ($currentYes || $currentNo): ?>
                    <p class="ssp-muted">Răspunsul tău anterior: <b><?= $currentYes ? 'Particip' : 'Nu particip' ?></b>.</p>
                <?php endif; ?>
            </div>
        <?php elseif ($state === 'closed'): ?>
            <div class="ssp-card">
                <h2>Înscrierea s-a încheiat</h2>
                <p>Perioada de înscriere s-a încheiat. Repartizarea se face în ziua următoare, dacă numărul participanților este par. Vei primi o notificare pe portal cu persoana căreia îi oferi un cadou.</p>
                <?php if ($currentYes): ?>
                    <p class="ssp-muted">Ai ales să participi. Așteaptă notificarea cu repartizarea.</p>
                <?php elseif ($currentNo): ?>
                    <p class="ssp-muted">Ai ales să nu participi.</p>
                <?php else: ?>
                    <p class="ssp-muted">Nu ai înregistrat un răspuns în perioada de înscriere.</p>
                <?php endif; ?>
            </div>
        <?php elseif ($state === 'insufficient'): ?>
            <div class="ssp-card ssp-warning">
                <h2>Participanți insuficienți</h2>
                <p>Nu s-au înscris suficiente persoane pentru a face repartizarea. Administratorul a fost notificat.</p>
                <?php if ($currentYes): ?>
                    <p class="ssp-muted">Ai ales să participi, dar evenimentul nu poate continua fără cel puțin 2 participanți.</p>
                <?php endif; ?>
            </div>
        <?php elseif ($state === 'odd'): ?>
            <div class="ssp-card ssp-warning">
                <h2>Număr impar de participanți</h2>
                <p>Numărul participanților este impar, iar repartizarea necesită un număr par. Administratorul a fost notificat și poate corecta lista.</p>
                <?php if ($currentYes): ?>
                    <p class="ssp-muted">Ai ales să participi. Așteaptă ca administratorul să finalizeze repartizarea.</p>
                <?php endif; ?>
            </div>
        <?php elseif ($state === 'hold'): ?>
            <div class="ssp-card">
                <h2>Repartizarea este în pregătire</h2>
                <p>Administratorul corectează lista de participanți. Repartizarea va fi finalizată în curând.</p>
            </div>
        <?php elseif ($state === 'cancelled'): ?>
            <div class="ssp-card ssp-warning">
                <h2>Eveniment anulat</h2>
                <p>Acest eveniment Secret Santa a fost anulat de administrator.</p>
            </div>
        <?php endif; ?>

        <?php if ($state === 'drawn'): ?>
            <?php if ($currentYes && $assignment && $receiver): ?>
                <div class="ssp-card ssp-assignment">
                    <span class="ssp-assignment-label">Cadoul tău secret este pentru</span>
                    <h2><?= $h(Notifier::userName($receiver)) ?></h2>
                    <?php $receiverDetails = Notifier::userDetails($receiver); ?>
                    <?php if ($receiverDetails !== ''): ?>
                        <p class="ssp-muted"><?= $h($receiverDetails) ?></p>
                    <?php endif; ?>
                    <?php if (trim((string) ($event['BUDGET'] ?? '')) !== ''): ?>
                        <p><b>Buget recomandat:</b> <?= $h($event['BUDGET']) ?></p>
                    <?php endif; ?>
                    <p>Păstrează secretă identitatea ta și oferă cadoul la eveniment.</p>
                </div>
            <?php elseif ($currentYes): ?>
                <div class="ssp-card ssp-warning">
                    <h2>Repartizarea nu este disponibilă</h2>
                    <p>Ai ales să participi, dar repartizarea nu a putut fi finalizată. Contactează administratorul.</p>
                </div>
            <?php elseif ($currentNo): ?>
                <div class="ssp-card">
                    <h2>Nu participi</h2>
                    <p>Ai ales să nu participi la acest Secret Santa. Îți poți retrage răspunsul doar dacă administratorul redeschide înscrierea.</p>
                </div>
            <?php else: ?>
                <div class="ssp-card">
                    <h2>Nu ai fost înscris(ă)</h2>
                    <p>Nu ai înregistrat un răspuns în perioada de înscriere, așa că nu ai primit o persoană căreia să îi oferi cadou.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if ($description !== ''): ?>
            <div class="ssp-card">
                <h2>Despre eveniment</h2>
                <p><?= $nl($description) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($eventDate !== '' || $eventDetails !== ''): ?>
            <div class="ssp-card">
                <h2>Ziua evenimentului</h2>
                <?php if ($eventDate !== ''): ?>
                    <p class="ssp-event-date"><?= $h(EventService::formatDate($eventDate)) ?></p>
                <?php endif; ?>
                <?php if ($eventDetails !== ''): ?>
                    <p><?= $nl($eventDetails) ?></p>
                <?php else: ?>
                    <p class="ssp-muted">Detaliile despre oră și locație vor fi anunțate.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="ssp-footer-note">
            <b>Confidențialitate:</b> numele persoanei pe care o ajuți este afișat doar în contul tău și în notificarea personală.
            Nu îl dezvălui celorlalți participanți.
        </div>
    <?php endif; ?>
</div>
