<?php

use Bitrix\Main\Application;
use Bitrix\Main\Loader;
use Bitrix\Secretsanta\EventService;
use Bitrix\Secretsanta\Notifier;
use Bitrix\Secretsanta\Permissions;
use Bitrix\Secretsanta\Schema;
use Bitrix\Secretsanta\Settings;

global $USER;

Loader::includeModule('bitrix.secretsanta');

try {
    Schema::migrate();
} catch (\Throwable $exception) {
    // Never block the admin page; the diagnostics card reports problems.
}

if (! ($USER instanceof \CUser)) {
    $APPLICATION->AuthForm('Sesiune Bitrix invalidă.');
    die();
}

if (! Permissions::canManageSettings()) {
    $APPLICATION->AuthForm('Nu aveți acces la administrarea Secret Santa.');
    die();
}

$APPLICATION->SetTitle('Secret Santa');
$ssaAdminCss = @file_get_contents(__DIR__.'/admin.css') ?: '';

function ssa_h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function ssa_url(string $tab, int $year): string
{
    return '/bitrix/admin/bitrix_secretsanta_admin.php?tab='.urlencode($tab)
        .'&year='.$year.'&lang='.urlencode((string) LANGUAGE_ID);
}

function ssa_redirect(string $tab, int $year, string $type, string $message): void
{
    $_SESSION['SECRETSANTA_ADMIN_FLASH'] = ['type' => $type, 'message' => $message];
    LocalRedirect(ssa_url($tab, $year));
    exit;
}

function ssa_datetime(?string $value): string
{
    $value = trim((string) $value);
    if ($value === '') {
        return '—';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date('d.m.Y H:i', $timestamp);
}

$allowedTabs = ['event', 'participants'];
$tab = (string) ($_GET['tab'] ?? 'event');
if (! in_array($tab, $allowedTabs, true)) {
    $tab = 'event';
}

$year = (int) ($_GET['year'] ?? 0);
if ($year < 2000 || $year > 2100) {
    $year = Settings::currentYear();
}

$notice = '';
$error = '';

if (! empty($_SESSION['SECRETSANTA_ADMIN_FLASH']) && is_array($_SESSION['SECRETSANTA_ADMIN_FLASH'])) {
    $flash = $_SESSION['SECRETSANTA_ADMIN_FLASH'];
    unset($_SESSION['SECRETSANTA_ADMIN_FLASH']);

    if (($flash['type'] ?? '') === 'error') {
        $error = (string) ($flash['message'] ?? '');
    } else {
        $notice = (string) ($flash['message'] ?? '');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ! empty($_POST['ss_action'])) {
    if (! check_bitrix_sessid()) {
        ssa_redirect($tab, $year, 'error', 'Sesiunea a expirat. Reîncărcați pagina.');
    }

    $action = is_string($_POST['ss_action']) ? $_POST['ss_action'] : '';

    try {
        switch ($action) {
            case 'save_event':
                $targetYear = (int) ($_POST['YEAR'] ?? $year);
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $result = EventService::saveEvent($_POST, $eventId > 0 ? $eventId : null);

                ssa_redirect(
                    'event',
                    $targetYear,
                    $result['ok'] ? 'ok' : 'error',
                    $result['message']
                );
                break;

            case 'finalize':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $result = EventService::finalize($eventId, true, true);
                ssa_redirect('event', $year, $result['ok'] ? 'ok' : 'error', $result['message']);
                break;

            case 'reset_draw':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $result = EventService::resetDraw($eventId);
                ssa_redirect('event', $year, $result['ok'] ? 'ok' : 'error', $result['message']);
                break;

            case 'reopen_voting':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $result = EventService::reopenVoting($eventId);
                ssa_redirect('event', $year, $result['ok'] ? 'ok' : 'error', $result['message']);
                break;

            case 'set_participant':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $participantUserId = (int) ($_POST['USER_ID'] ?? 0);
                $choice = is_string($_POST['PARTICIPATES'] ?? '') ? (string) $_POST['PARTICIPATES'] : 'Y';
                $result = EventService::adminSetParticipant($eventId, $participantUserId, $choice);
                ssa_redirect('participants', $year, $result['ok'] ? 'ok' : 'error', $result['message']);
                break;

            case 'notify_assignments':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $sent = EventService::notifyAssignments($eventId);
                $message = $sent > 0
                    ? 'Au fost trimise '.$sent.' notificări de repartizare.'
                    : 'Nu existau notificări de repartizare în așteptare (sau notificările sunt dezactivate).';
                ssa_redirect('event', $year, 'ok', $message);
                break;

            case 'notify_event_day':
                $eventId = (int) ($_POST['EVENT_ID'] ?? 0);
                $sent = EventService::notifyEventDay($eventId, true);
                $message = $sent > 0
                    ? 'Au fost trimise '.$sent.' notificări pentru ziua evenimentului.'
                    : 'Nu existau notificări pentru ziua evenimentului de trimis (verificați data evenimentului și participanții).';
                ssa_redirect('event', $year, 'ok', $message);
                break;

            case 'test_notification':
                $result = Notifier::test(Permissions::userId());
                ssa_redirect(
                    'event',
                    $year,
                    $result['ok'] ? 'ok' : 'error',
                    $result['ok']
                        ? 'Notificarea de test a fost trimisă.'
                        : 'Notificarea de test nu a putut fi trimisă. Verificați modulul im.'
                );
                break;

            default:
                ssa_redirect($tab, $year, 'error', 'Acțiune necunoscută.');
        }
    } catch (\Throwable $exception) {
        ssa_redirect($tab, $year, 'error', 'Eroare: '.$exception->getMessage());
    }
}

$event = null;
$counts = ['total' => 0, 'yes' => 0, 'no' => 0, 'assigned' => 0, 'notified' => 0];

try {
    $event = EventService::forYear($year);
    if ($event) {
        $counts = EventService::counts((int) $event['ID']);
    }
} catch (\Throwable $exception) {
    $error = 'Datele modulului nu au putut fi încărcate: '.$exception->getMessage();
}

$defaults = EventService::defaultsForYear($year);
$state = $event ? EventService::state($event) : 'none';

$years = [];
try {
    $rows = \Bitrix\Secretsanta\EventTable::getList(['select' => ['EVENT_YEAR'], 'order' => ['EVENT_YEAR' => 'DESC']])->fetchAll();
    foreach ($rows as $row) {
        $years[] = (int) $row['EVENT_YEAR'];
    }
} catch (\Throwable $exception) {
}

require_once $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_after.php';

if ($error !== '') {
    CAdminMessage::ShowMessage(['MESSAGE' => $error, 'TYPE' => 'ERROR']);
}
if ($notice !== '') {
    CAdminMessage::ShowMessage(['MESSAGE' => $notice, 'TYPE' => 'OK']);
}
?>
<style><?= $ssaAdminCss ?></style>
<div class="ssa-wrap">
    <div class="ssa-tabs">
        <a href="<?= ssa_h(ssa_url('event', $year)) ?>" class="<?= $tab === 'event' ? 'active' : '' ?>">Setări</a>
        <a href="<?= ssa_h(ssa_url('participants', $year)) ?>" class="<?= $tab === 'participants' ? 'active' : '' ?>">Participanți</a>
    </div>

    <div class="ssa-yearbar">
        <form method="get" action="/bitrix/admin/bitrix_secretsanta_admin.php">
            <input type="hidden" name="tab" value="<?= ssa_h($tab) ?>">
            <input type="hidden" name="lang" value="<?= ssa_h(LANGUAGE_ID) ?>">
            <label for="ssa-year">Anul evenimentului:</label>
            <input id="ssa-year" type="number" name="year" min="2000" max="2100" value="<?= (int) $year ?>">
            <button class="ssa-btn" type="submit">Încarcă</button>
            <?php if ($years !== []): ?>
                <span class="ssa-muted">Ani existenți:
                    <?php foreach ($years as $existingYear): ?>
                        <a href="<?= ssa_h(ssa_url($tab, (int) $existingYear)) ?>"><?= (int) $existingYear ?></a>
                    <?php endforeach; ?>
                </span>
            <?php endif; ?>
        </form>
    </div>

<?php if ($tab === 'event'): ?>
    <?php if (! $event): ?>
        <div class="ssa-card ssa-empty-event">
            <h2>Nu există eveniment pentru anul <?= (int) $year ?></h2>
            <p>Poți crea evenimentul cu perioada implicită <b>01.12.<?= (int) $year ?> – 31.12.<?= (int) $year ?></b>. După creare poți modifica toate detaliile.</p>
        </div>
    <?php else: ?>
        <div class="ssa-grid">
            <div class="ssa-stat">
                <div class="lbl">Stare</div>
                <div class="val"><span class="ssa-badge <?= ssa_h($state) ?>"><?= ssa_h(EventService::statusLabel($state)) ?></span></div>
                <div class="ssa-muted"><?= ssa_h(EventService::periodLabel($event)) ?></div>
            </div>
            <div class="ssa-stat">
                <div class="lbl">Participanți</div>
                <div class="val"><?= (int) $counts['yes'] ?></div>
                <div class="ssa-muted"><?= (int) $counts['no'] ?> au refuzat · <?= (int) $counts['total'] ?> răspunsuri</div>
            </div>
            <div class="ssa-stat">
                <div class="lbl">Repartizare</div>
                <div class="val"><?= (int) $counts['assigned'] ?></div>
                <div class="ssa-muted"><?= (int) $counts['notified'] ?> notificate</div>
            </div>
            <div class="ssa-stat">
                <div class="lbl">Ziua evenimentului</div>
                <div class="val"><?= $event['EVENT_DATE'] ? ssa_h(EventService::formatDate(EventService::dateString($event['EVENT_DATE']))) : '—' ?></div>
                <div class="ssa-muted"><?= $event['EVENT_DATE'] ? 'notificare la '.ssa_h(Settings::eventNotifyTime()) : 'necompletată' ?></div>
            </div>
        </div>
    <?php endif; ?>

    <div class="ssa-card">
        <h2><?= $event ? 'Detaliile evenimentului' : 'Creează evenimentul' ?></h2>
        <form method="post" class="ssa-form">
            <?= bitrix_sessid_post() ?>
            <input type="hidden" name="ss_action" value="save_event">
            <input type="hidden" name="EVENT_ID" value="<?= $event ? (int) $event['ID'] : 0 ?>">

            <div class="ssa-row">
                <div class="field">
                    <label>Anul</label>
                    <input type="number" name="YEAR" min="2000" max="2100" value="<?= (int) ($event['EVENT_YEAR'] ?? $defaults['YEAR']) ?>" required>
                </div>
                <div class="field grow">
                    <label>Titlul evenimentului</label>
                    <input type="text" name="TITLE" value="<?= ssa_h($event['TITLE'] ?? $defaults['TITLE']) ?>" required>
                </div>
                <div class="field">
                    <label>Buget recomandat</label>
                    <input type="text" name="BUDGET" value="<?= ssa_h($event['BUDGET'] ?? '') ?>" placeholder="ex. 200 MDL">
                </div>
            </div>

            <div class="field">
                <label>Descrierea evenimentului</label>
                <textarea name="DESCRIPTION" rows="4" placeholder="Textul afișat pe pagina publică și în notificarea de repartizare."><?= ssa_h($event['DESCRIPTION'] ?? $defaults['DESCRIPTION']) ?></textarea>
            </div>

            <div class="ssa-row">
                <div class="field">
                    <label>Începutul înscrierii</label>
                    <input type="date" name="REG_START" value="<?= ssa_h($event ? EventService::dateString($event['REG_START']) : $defaults['REG_START']) ?>" required>
                </div>
                <div class="field">
                    <label>Sfârșitul înscrierii</label>
                    <input type="date" name="REG_END" value="<?= ssa_h($event ? EventService::dateString($event['REG_END']) : $defaults['REG_END']) ?>" required>
                </div>
                <div class="field">
                    <label>Ora limită în ultima zi</label>
                    <input type="time" name="REG_END_TIME" value="<?= ssa_h($event ? (string) $event['REG_END_TIME'] : $defaults['REG_END_TIME']) ?>" required>
                </div>
            </div>

            <div class="ssa-row">
                <div class="field">
                    <label>Ziua evenimentului (opțional)</label>
                    <input type="date" name="EVENT_DATE" value="<?= ssa_h($event && $event['EVENT_DATE'] ? EventService::dateString($event['EVENT_DATE']) : '') ?>">
                    <div class="ssa-hint">Pe această dată se trimite notificarea cu detaliile de mai jos. Recomandat după sfârșitul perioadei de înscriere.</div>
                </div>
            </div>

            <div class="field">
                <label>Detalii ziua evenimentului</label>
                <textarea name="EVENT_DETAILS" rows="6" placeholder="Data, ora, locația unde ne adunăm și alte detalii utile."><?= ssa_h($event['EVENT_DETAILS'] ?? '') ?></textarea>
                <div class="ssa-hint">Textul este trimis participanților pe data evenimentului, la ora configurată în setările modulului.</div>
            </div>

            <div class="ssa-form-actions">
                <button class="ssa-btn primary" type="submit"><?= $event ? 'Salvează modificările' : 'Creează evenimentul' ?></button>
                <?php if ($event): ?>
                    <span class="ssa-muted">Stare curentă: <?= ssa_h(EventService::statusLabel($state)) ?></span>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <?php if ($event): ?>
        <div class="ssa-card">
            <h2>Repartizare</h2>
            <?php if (in_array((string) $event['STATUS'], [EventService::STATUS_INSUFFICIENT, EventService::STATUS_ODD, EventService::STATUS_HOLD], true)): ?>
                <div class="ssa-alert">
                    Evenimentul nu este în stare de vot. Dacă ați setat o perioadă de înscriere curentă,
                    apăsați <b>Redeschide votarea</b> pentru ca utilizatorii să poată alege din nou.
                </div>
            <?php endif; ?>
            <div class="ssa-actions">
                <?php if (in_array((string) $event['STATUS'], [EventService::STATUS_INSUFFICIENT, EventService::STATUS_ODD, EventService::STATUS_HOLD], true)): ?>
                    <form method="post" onsubmit="return confirm('Redeschizi votarea? Statusul evenimentului devine Înscriere deschisă.');">
                        <?= bitrix_sessid_post() ?>
                        <input type="hidden" name="ss_action" value="reopen_voting">
                        <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                        <button class="ssa-btn primary" type="submit">Redeschide votarea</button>
                    </form>
                <?php endif; ?>

                <form method="post" onsubmit="return confirm('Finalizezi repartizarea acum? Numărul participanților trebuie să fie par. Dacă există deja o repartizare, aceasta va fi înlocuită și notificările vor fi retrimise.');">
                    <?= bitrix_sessid_post() ?>
                    <input type="hidden" name="ss_action" value="finalize">
                    <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                    <button class="ssa-btn primary" type="submit">Finalizează repartizarea acum</button>
                </form>

                <?php if ((int) $counts['assigned'] > 0): ?>
                    <form method="post" onsubmit="return confirm('Ștergi repartizarea? Voturile pot fi corectate în tabul Participanți, apoi repartizarea se poate face din nou. Notificările deja trimise nu pot fi retrase.');">
                        <?= bitrix_sessid_post() ?>
                        <input type="hidden" name="ss_action" value="reset_draw">
                        <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                        <button class="ssa-btn danger" type="submit">Șterge repartizarea (pentru corecturi)</button>
                    </form>
                <?php endif; ?>

                <form method="post">
                    <?= bitrix_sessid_post() ?>
                    <input type="hidden" name="ss_action" value="notify_assignments">
                    <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                    <button class="ssa-btn" type="submit">Retrimite notificările netrimise</button>
                </form>

                <form method="post">
                    <?= bitrix_sessid_post() ?>
                    <input type="hidden" name="ss_action" value="notify_event_day">
                    <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                    <button class="ssa-btn" type="submit">Trimite notificarea zilei evenimentului acum</button>
                </form>

                <form method="post">
                    <?= bitrix_sessid_post() ?>
                    <input type="hidden" name="ss_action" value="test_notification">
                    <button class="ssa-btn" type="submit">Trimite notificare de test</button>
                </form>
            </div>
            <div class="ssa-hint">
                Repartizarea se face automat (dacă este activată) în ziua următoare după <b>Sfârșitul înscrierii</b>,
                dacă numărul participanților este par. Agentul rulează la fiecare 15 minute.
                Notificarea zilei evenimentului se trimite pe data evenimentului, la ora <?= ssa_h(Settings::eventNotifyTime()) ?>.
            </div>
        </div>

        <div class="ssa-card">
            <h2>Diagnostic</h2>
            <?php $diagnostics = Schema::ensureUpToDate(); ?>
            <div class="ssa-diagnostics">
                <div>im: <b><?= Loader::includeModule('im') ? 'da' : 'nu' ?></b></div>
                <div>pull: <b><?= Loader::includeModule('pull') ? 'da' : 'nu' ?></b></div>
                <div>notificări: <b><?= Settings::notificationsEnabled() ? 'activate' : 'dezactivate' ?></b></div>
                <div>repartizare automată: <b><?= Settings::autoDraw() ? 'da' : 'nu' ?></b></div>
                <div>agent: <b>la fiecare 15 minute</b></div>
                <div>notificări de repartizare: <b><?= (int) $counts['notified'] ?>/<?= (int) $counts['assigned'] ?></b></div>
            </div>
            <pre class="ssa-pre"><?= ssa_h(implode("\n", $diagnostics['report'])) ?></pre>
            <?php if (Notifier::lastLog() !== ''): ?>
                <pre class="ssa-pre"><?= ssa_h(Notifier::lastLog()) ?></pre>
            <?php endif; ?>
        </div>
    <?php endif; ?>

<?php elseif ($tab === 'participants'): ?>
    <div class="ssa-grid">
        <div class="ssa-stat"><div class="lbl">Răspunsuri</div><div class="val"><?= (int) $counts['total'] ?></div></div>
        <div class="ssa-stat good"><div class="lbl">Participă</div><div class="val"><?= (int) $counts['yes'] ?></div></div>
        <div class="ssa-stat bad"><div class="lbl">Nu participă</div><div class="val"><?= (int) $counts['no'] ?></div></div>
        <div class="ssa-stat"><div class="lbl">Repartizare</div><div class="val"><?= (int) $counts['assigned'] ?></div><div class="ssa-muted"><?= (int) $counts['notified'] ?> notificate</div></div>
    </div>

    <div class="ssa-card">
        <h2>Participanți — <?= (int) $year ?></h2>
        <?php if (! $event): ?>
            <div class="ssa-empty">Nu există eveniment pentru acest an.</div>
        <?php else: ?>
            <?php $isDrawn = (string) $event['STATUS'] === EventService::STATUS_DRAWN; ?>
            <?php if ($isDrawn): ?>
                <div class="ssa-alert">
                    Repartizarea este deja făcută. Pentru a modifica voturile, ștergeți repartizarea din tabul
                    <b>Setări</b>, corectați aici, apoi finalizați din nou.
                </div>
            <?php else: ?>
                <?php if (in_array((string) $event['STATUS'], [EventService::STATUS_ODD, EventService::STATUS_INSUFFICIENT, EventService::STATUS_HOLD], true)): ?>
                    <div class="ssa-alert">
                        După ce corectați voturile, deschideți tabul <b>Setări</b> și apăsați
                        <b>Finalizează repartizarea acum</b>.
                    </div>
                <?php endif; ?>
                <?php
                $allUsers = [];
                try {
                    $allUsers = Application::getConnection()->query(
                        "SELECT ID, NAME, LAST_NAME, EMAIL, LOGIN FROM b_user WHERE ACTIVE = 'Y' ORDER BY LAST_NAME ASC, NAME ASC LIMIT 1000"
                    )->fetchAll() ?: [];
                } catch (\Throwable $exception) {
                    $allUsers = [];
                }
                ?>
                <?php if ($allUsers !== []): ?>
                    <form method="post" class="ssa-add-participant">
                        <?= bitrix_sessid_post() ?>
                        <input type="hidden" name="ss_action" value="set_participant">
                        <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                        <div class="ssa-row">
                            <div class="field grow">
                                <label>Adaugă sau modifică un utilizator</label>
                                <select name="USER_ID" required>
                                    <option value="">Alege utilizatorul...</option>
                                    <?php foreach ($allUsers as $portalUser): ?>
                                        <?php
                                        $portalName = trim((string) ($portalUser['LAST_NAME'] ?? '').' '.(string) ($portalUser['NAME'] ?? ''));
                                        if ($portalName === '') {
                                            $portalName = (string) ($portalUser['LOGIN'] ?? ('#'.(int) $portalUser['ID']));
                                        }
                                        ?>
                                        <option value="<?= (int) $portalUser['ID'] ?>"><?= ssa_h($portalName) ?><?= ! empty($portalUser['EMAIL']) ? ' — '.ssa_h((string) $portalUser['EMAIL']) : '' ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="field">
                                <label>Vot</label>
                                <select name="PARTICIPATES">
                                    <option value="Y">Participă</option>
                                    <option value="N">Nu participă</option>
                                </select>
                            </div>
                            <div class="field" style="justify-content:flex-end;">
                                <button class="ssa-btn primary" type="submit">Salvează votul</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            <?php endif; ?>

            <?php $participants = EventService::participants((int) $event['ID']); ?>
            <?php if ($participants === []): ?>
                <div class="ssa-empty">Niciun utilizator nu a răspuns încă.</div>
            <?php else: ?>
                <table class="ssa-table">
                    <thead>
                    <tr>
                        <th>Utilizator</th>
                        <th>Email</th>
                        <th>Vot</th>
                        <th>Actualizat</th>
                        <th>Notificare eveniment</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($participants as $participant): ?>
                        <?php $user = Notifier::user((int) $participant['USER_ID']); ?>
                        <tr>
                            <td><?= ssa_h(Notifier::userName($user)) ?> <span class="ssa-muted">#<?= (int) $participant['USER_ID'] ?></span></td>
                            <td><?= ssa_h((string) ($user['EMAIL'] ?? '')) ?></td>
                            <td>
                                <?php if ($isDrawn): ?>
                                    <?php if ((string) $participant['PARTICIPATES'] === 'Y'): ?>
                                        <span class="ssa-badge open">Participă</span>
                                    <?php else: ?>
                                        <span class="ssa-badge insufficient">Nu participă</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <form method="post" class="ssa-inline-form">
                                        <?= bitrix_sessid_post() ?>
                                        <input type="hidden" name="ss_action" value="set_participant">
                                        <input type="hidden" name="EVENT_ID" value="<?= (int) $event['ID'] ?>">
                                        <input type="hidden" name="USER_ID" value="<?= (int) $participant['USER_ID'] ?>">
                                        <select name="PARTICIPATES">
                                            <option value="Y" <?= (string) $participant['PARTICIPATES'] === 'Y' ? 'selected' : '' ?>>Participă</option>
                                            <option value="N" <?= (string) $participant['PARTICIPATES'] === 'N' ? 'selected' : '' ?>>Nu participă</option>
                                        </select>
                                        <button class="ssa-btn sm" type="submit">Salvează</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                            <td><?= ssa_h(ssa_datetime((string) $participant['UPDATED_AT'])) ?></td>
                            <td><?= (string) $participant['EVENT_NOTIFIED'] === 'Y' ? 'trimisă' : '—' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>
    </div>
<?php endif; ?>
</div>
