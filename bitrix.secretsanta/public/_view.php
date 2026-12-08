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

$icons = [
    'gift' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="4" rx="1"/><path d="M12 8v13"/><path d="M5 12v9h14v-9"/><path d="M7.5 8a2.5 2.5 0 1 1 0-5C11 3 12 8 12 8s1-5 4.5-5a2.5 2.5 0 1 1 0 5"/></svg>',
    'calendar' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg>',
    'users' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
    'clock' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
    'shield' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3 5 6v5c0 4.5 3 8.2 7 10 4-1.8 7-5.5 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/></svg>',
    'check' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>',
    'x' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 6 12 12M18 6 6 18"/></svg>',
    'alert' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 4 2.5 20h19L12 4Z"/><path d="M12 9v5"/><path d="M12 17.5h.01"/></svg>',
    'spark' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8L12 3Z"/><path d="m19 16 .8 2.2L22 19l-2.2.8L19 22l-.8-2.2L16 19l2.2-.8L19 16Z"/></svg>',
    'arrow' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg>',
];
$icon = static fn (string $name): string => $icons[$name] ?? '';

$currentYes = $participant && (string) $participant['PARTICIPATES'] === 'Y';
$currentNo = $participant && (string) $participant['PARTICIPATES'] === 'N';
$eventDate = $event ? EventService::dateString($event['EVENT_DATE'] ?? '') : '';
$eventDetails = $event ? trim((string) ($event['EVENT_DETAILS'] ?? '')) : '';
$description = $event ? trim((string) ($event['DESCRIPTION'] ?? '')) : '';
$budget = $event ? trim((string) ($event['BUDGET'] ?? '')) : '';
$year = $event ? (int) $event['EVENT_YEAR'] : 0;
$eventDateLabel = $eventDate !== '' ? EventService::formatDate($eventDate) : '';
?>
<div class="ssp">
    <section class="ssp-hero">
        <span class="ssp-hero-glow ssp-hero-glow-a"></span>
        <span class="ssp-hero-glow ssp-hero-glow-b"></span>
        <div class="ssp-hero-inner">
            <div class="ssp-brand">
                <span class="ssp-brand-icon"><?= $icon('gift') ?></span>
                <span class="ssp-brand-text">Secret Santa<?= $year > 0 ? ' · '.$year : '' ?></span>
            </div>

            <div class="ssp-hero-heading">
                <h1><?= $h($event['TITLE'] ?? 'Secret Santa') ?></h1>
                <?php if ($event): ?>
                    <span class="ssp-status <?= $h($state) ?>"><?= $h(EventService::statusLabel($state)) ?></span>
                <?php endif; ?>
            </div>

            <p class="ssp-lead">
                <?php if ($event): ?>
                    Alege să participi și primești un nume secret. După închiderea înscrierilor,
                    sistemul repartizează automat persoana căreia îi oferi un cadou.
                <?php else: ?>
                    Evenimentul nu este configurat încă.
                <?php endif; ?>
            </p>

            <?php if ($event): ?>
                <div class="ssp-hero-meta">
                    <span class="ssp-hero-meta-item"><?= $icon('calendar') ?> <?= $h(EventService::periodLabel($event)) ?></span>
                    <span class="ssp-hero-meta-item"><?= $icon('users') ?> <?= (int) $counts['yes'] ?> participanți</span>
                    <?php if ($eventDateLabel !== ''): ?>
                        <span class="ssp-hero-meta-item"><?= $icon('clock') ?> <?= $h($eventDateLabel) ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php foreach ($messages as $message): ?>
        <div class="ssp-alert ok"><?= $h($message) ?></div>
    <?php endforeach; ?>
    <?php foreach ($errors as $error): ?>
        <div class="ssp-alert err"><?= $h($error) ?></div>
    <?php endforeach; ?>

    <?php if (! $event): ?>
        <div class="ssp-empty-state">
            <span class="ssp-empty-icon"><?= $icon('calendar') ?></span>
            <h2>Evenimentul nu este configurat încă</h2>
            <p>Administratorul nu a publicat încă un eveniment Secret Santa. Reveniți mai târziu.</p>
        </div>
    <?php else: ?>
        <div class="ssp-layout">
            <main class="ssp-main">
                <?php if ($state === 'open'): ?>
                    <div class="ssp-card ssp-choice-card">
                        <div class="ssp-card-heading">
                            <div>
                                <span class="ssp-eyebrow">Alegerea ta</span>
                                <h2>Participi la Secret Santa?</h2>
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
                            <button class="ssp-choice ssp-choice-yes <?= $currentYes ? 'selected' : '' ?>" type="submit" name="ss_action" value="participate">
                                <span class="ssp-choice-icon"><?= $icon('check') ?></span>
                                <span class="ssp-choice-text"><strong>Particip</strong><small>Vreau să ofer și să primesc un cadou</small></span>
                                <span class="ssp-choice-arrow"><?= $icon('arrow') ?></span>
                            </button>
                            <button class="ssp-choice ssp-choice-no <?= $currentNo ? 'selected' : '' ?>" type="submit" name="ss_action" value="decline">
                                <span class="ssp-choice-icon"><?= $icon('x') ?></span>
                                <span class="ssp-choice-text"><strong>Nu particip</strong><small>Nu vreau să mă înscriu</small></span>
                                <span class="ssp-choice-arrow"><?= $icon('arrow') ?></span>
                            </button>
                        </form>

                        <p class="ssp-note">Dacă alegi „Particip”, vei primi pe portal numele persoanei căreia îi oferi un cadou în ziua următoare după închiderea înscrierilor.</p>
                    </div>
                <?php elseif ($state === 'upcoming'): ?>
                    <div class="ssp-card ssp-state-card">
                        <span class="ssp-state-icon blue"><?= $icon('calendar') ?></span>
                        <div>
                            <span class="ssp-eyebrow">Urmează</span>
                            <h2>Înscrierea nu a început încă</h2>
                            <p>Te poți înscrie începând cu <b><?= $h(EventService::formatDate(EventService::dateString($event['REG_START']))) ?></b>.</p>
                            <?php if ($currentYes || $currentNo): ?>
                                <p class="ssp-muted">Răspunsul tău anterior: <b><?= $currentYes ? 'Particip' : 'Nu particip' ?></b>.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($state === 'closed'): ?>
                    <div class="ssp-card ssp-state-card">
                        <span class="ssp-state-icon amber"><?= $icon('clock') ?></span>
                        <div>
                            <span class="ssp-eyebrow">Înscriere încheiată</span>
                            <h2>Se pregătește repartizarea</h2>
                            <p>Perioada de înscriere s-a încheiat. Repartizarea se face în ziua următoare, dacă numărul participanților este par. Vei primi o notificare pe portal.</p>
                            <?php if ($currentYes): ?>
                                <p class="ssp-muted">Ai ales să participi. Așteaptă notificarea cu repartizarea.</p>
                            <?php elseif ($currentNo): ?>
                                <p class="ssp-muted">Ai ales să nu participi.</p>
                            <?php else: ?>
                                <p class="ssp-muted">Nu ai înregistrat un răspuns în perioada de înscriere.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($state === 'insufficient'): ?>
                    <div class="ssp-card ssp-state-card ssp-warning">
                        <span class="ssp-state-icon red"><?= $icon('alert') ?></span>
                        <div>
                            <span class="ssp-eyebrow">Nu se poate repartiza</span>
                            <h2>Participanți insuficienți</h2>
                            <p>Nu s-au înscris suficiente persoane pentru a face repartizarea. Administratorul a fost notificat.</p>
                            <?php if ($currentYes): ?>
                                <p class="ssp-muted">Ai ales să participi, dar evenimentul nu poate continua fără cel puțin 2 participanți.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($state === 'odd'): ?>
                    <div class="ssp-card ssp-state-card ssp-warning">
                        <span class="ssp-state-icon orange"><?= $icon('alert') ?></span>
                        <div>
                            <span class="ssp-eyebrow">Nu se poate repartiza</span>
                            <h2>Număr impar de participanți</h2>
                            <p>Numărul participanților este impar, iar repartizarea necesită un număr par. Administratorul a fost notificat și poate corecta lista.</p>
                            <?php if ($currentYes): ?>
                                <p class="ssp-muted">Ai ales să participi. Așteaptă ca administratorul să finalizeze repartizarea.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php elseif ($state === 'hold'): ?>
                    <div class="ssp-card ssp-state-card">
                        <span class="ssp-state-icon blue"><?= $icon('clock') ?></span>
                        <div>
                            <span class="ssp-eyebrow">În pregătire</span>
                            <h2>Repartizarea este în pregătire</h2>
                            <p>Administratorul corectează lista de participanți. Repartizarea va fi finalizată în curând.</p>
                        </div>
                    </div>
                <?php elseif ($state === 'cancelled'): ?>
                    <div class="ssp-card ssp-state-card ssp-warning">
                        <span class="ssp-state-icon red"><?= $icon('x') ?></span>
                        <div>
                            <span class="ssp-eyebrow">Anulat</span>
                            <h2>Eveniment anulat</h2>
                            <p>Acest eveniment Secret Santa a fost anulat de administrator.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($state === 'drawn'): ?>
                    <?php if ($currentYes && $assignment && $receiver): ?>
                        <div class="ssp-card ssp-assignment">
                            <div class="ssp-assignment-head">
                                <div>
                                    <span class="ssp-eyebrow">Cadoul tău secret este pentru</span>
                                    <h2><?= $h(Notifier::userName($receiver)) ?></h2>
                                </div>
                                <span class="ssp-assignment-icon"><?= $icon('gift') ?></span>
                            </div>
                            <?php $receiverDetails = Notifier::userDetails($receiver); ?>
                            <?php if ($receiverDetails !== ''): ?>
                                <p class="ssp-muted"><?= $h($receiverDetails) ?></p>
                            <?php endif; ?>
                            <div class="ssp-assignment-meta">
                                <?php if ($budget !== ''): ?>
                                    <div><span>Buget recomandat</span><strong><?= $h($budget) ?></strong></div>
                                <?php endif; ?>
                                <?php if ($eventDateLabel !== ''): ?>
                                    <div><span>Ziua evenimentului</span><strong><?= $h($eventDateLabel) ?></strong></div>
                                <?php endif; ?>
                            </div>
                            <p class="ssp-note">Păstrează secretă identitatea ta și oferă cadoul la eveniment.</p>
                        </div>
                    <?php elseif ($currentYes): ?>
                        <div class="ssp-card ssp-state-card ssp-warning">
                            <span class="ssp-state-icon red"><?= $icon('alert') ?></span>
                            <div>
                                <h2>Repartizarea nu este disponibilă</h2>
                                <p>Ai ales să participi, dar repartizarea nu a putut fi finalizată. Contactează administratorul.</p>
                            </div>
                        </div>
                    <?php elseif ($currentNo): ?>
                        <div class="ssp-card ssp-state-card">
                            <span class="ssp-state-icon gray"><?= $icon('x') ?></span>
                            <div>
                                <h2>Nu participi</h2>
                                <p>Ai ales să nu participi la acest Secret Santa.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="ssp-card ssp-state-card">
                            <span class="ssp-state-icon gray"><?= $icon('users') ?></span>
                            <div>
                                <h2>Nu ai fost înscris(ă)</h2>
                                <p>Nu ai înregistrat un răspuns în perioada de înscriere, așa că nu ai primit o persoană căreia să îi oferi cadou.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($description !== ''): ?>
                    <div class="ssp-card">
                        <div class="ssp-card-heading">
                            <div>
                                <span class="ssp-eyebrow">Despre</span>
                                <h2>Despre eveniment</h2>
                            </div>
                            <span class="ssp-card-icon"><?= $icon('spark') ?></span>
                        </div>
                        <p><?= $nl($description) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($eventDateLabel !== '' || $eventDetails !== ''): ?>
                    <div class="ssp-card">
                        <div class="ssp-card-heading">
                            <div>
                                <span class="ssp-eyebrow">Ne vedem</span>
                                <h2>Ziua evenimentului</h2>
                            </div>
                            <span class="ssp-card-icon"><?= $icon('calendar') ?></span>
                        </div>
                        <?php if ($eventDateLabel !== ''): ?>
                            <div class="ssp-event-date"><?= $icon('calendar') ?> <?= $h($eventDateLabel) ?></div>
                        <?php endif; ?>
                        <?php if ($eventDetails !== ''): ?>
                            <p><?= $nl($eventDetails) ?></p>
                        <?php else: ?>
                            <p class="ssp-muted">Detaliile despre oră și locație vor fi anunțate.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </main>

            <aside class="ssp-sidebar">
                <div class="ssp-card ssp-details-card">
                    <div class="ssp-card-heading">
                        <div>
                            <span class="ssp-eyebrow">Rezumat</span>
                            <h2>Detalii eveniment</h2>
                        </div>
                        <span class="ssp-card-icon"><?= $icon('spark') ?></span>
                    </div>
                    <ul class="ssp-detail-list">
                        <li><span>Perioada de înscriere</span><strong><?= $h(EventService::periodLabel($event)) ?></strong></li>
                        <li><span>Participanți înscriși</span><strong><?= (int) $counts['yes'] ?></strong></li>
                        <li><span>Ziua evenimentului</span><strong><?= $eventDateLabel !== '' ? $h($eventDateLabel) : 'Se anunță' ?></strong></li>
                        <li><span>Buget recomandat</span><strong><?= $budget !== '' ? $h($budget) : '—' ?></strong></li>
                    </ul>
                </div>

                <div class="ssp-card ssp-privacy-card">
                    <span class="ssp-card-icon"><?= $icon('shield') ?></span>
                    <h2>Confidențialitate</h2>
                    <p>Numele persoanei pe care o ajuți este afișat doar în contul tău și în notificarea personală. Nu îl dezvălui celorlalți participanți.</p>
                </div>
            </aside>
        </div>
    <?php endif; ?>
</div>
