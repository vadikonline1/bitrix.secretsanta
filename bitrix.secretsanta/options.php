<?php

use Bitrix\Main\Loader;
use Bitrix\Secretsanta\Permissions;
use Bitrix\Secretsanta\Settings;

IncludeModuleLangFile(__FILE__);
Loader::includeModule('bitrix.secretsanta');

$module_id = 'bitrix.secretsanta';

if ($APPLICATION->GetGroupRight($module_id) < 'S' && ! Permissions::canManageSettings()) {
    $APPLICATION->AuthForm('Nu aveți acces la setările Secret Santa.');
}

$saved = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && check_bitrix_sessid()) {
    $notifyTime = trim((string) ($_POST['EVENT_NOTIFY_TIME'] ?? '09:00'));
    if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $notifyTime)) {
        $notifyTime = '09:00';
    }

    Settings::save([
        'EVENT_NOTIFY_TIME' => $notifyTime,
        'AUTO_DRAW' => ! empty($_POST['AUTO_DRAW']) ? 'Y' : 'N',
        'NOTIFY_IM' => ! empty($_POST['NOTIFY_IM']) ? 'Y' : 'N',
        'NOTIFY_EMAIL' => ! empty($_POST['NOTIFY_EMAIL']) ? 'Y' : 'N',
    ]);

    $saved = true;
}

$APPLICATION->SetTitle('Secret Santa — setări modul');
require_once $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/prolog_admin_after.php';

$tabControl = new CAdminTabControl('tabControl', [
    ['DIV' => 'edit1', 'TAB' => 'Setări Secret Santa', 'TITLE' => 'Setări globale pentru notificări și repartizare'],
]);

if ($saved) {
    CAdminMessage::ShowMessage(['MESSAGE' => 'Setările au fost salvate.', 'TYPE' => 'OK']);
}
?>
<form method="post" action="<?= $APPLICATION->GetCurPage() ?>?mid=<?= htmlspecialchars($module_id) ?>&lang=<?= LANGUAGE_ID ?>">
    <?= bitrix_sessid_post() ?>
    <?php $tabControl->Begin(); ?>
    <?php $tabControl->BeginNextTab(); ?>
    <tr>
        <td width="40%">Ora notificării pentru ziua evenimentului:</td>
        <td>
            <input type="time" name="EVENT_NOTIFY_TIME" value="<?= htmlspecialchars(Settings::eventNotifyTime()) ?>">
            <div class="adm-info-message" style="margin-top:6px;">
                Pe data evenimentului, la această oră, participanții primesc textul din câmpul
                <b>Detalii ziua evenimentului</b>.
            </div>
        </td>
    </tr>
    <tr>
        <td>Repartizare automată:</td>
        <td>
            <label>
                <input type="checkbox" name="AUTO_DRAW" value="1" <?= Settings::autoDraw() ? 'checked' : '' ?>>
                Repartizează automat cadourile în ziua următoare după înscriere
            </label>
            <div class="adm-info-message" style="margin-top:6px;">
                Agentul rulează la fiecare 15 minute. Dacă este dezactivat, repartizarea se face manual
                din <b>Servicii → Secret Santa → Setări</b>.
            </div>
        </td>
    </tr>
    <tr>
        <td>Notificări prin portal:</td>
        <td>
            <label>
                <input type="checkbox" name="NOTIFY_IM" value="1" <?= Settings::notificationsEnabled() ? 'checked' : '' ?>>
                Trimite notificări IM / push și evenimente Pull
            </label>
            <div class="adm-info-message" style="margin-top:6px;">
                Notificările folosesc modulul standard <b>im</b> al portalului.
            </div>
        </td>
    </tr>
    <tr>
        <td>Notificări email:</td>
        <td>
            <label>
                <input type="checkbox" name="NOTIFY_EMAIL" value="1" <?= Settings::emailNotificationsEnabled() ? 'checked' : '' ?>>
                Trimite și email către utilizator
            </label>
            <div class="adm-info-message" style="margin-top:6px;">
                Se folosește șablonul de mail <b>SECRETSANTA_NOTIFY</b>. Dacă șablonul lipsește,
                modulul îl creează automat la prima trimitere.
            </div>
        </td>
    </tr>
    <tr>
        <td>Pagina publică:</td>
        <td>
            <a href="/secretsanta/" target="_blank">/secretsanta/</a>
            <div class="adm-info-message" style="margin-top:6px;">
                Adăugați acest link în meniul public al portalului.
            </div>
        </td>
    </tr>
    <tr>
        <td>Administrare:</td>
        <td>
            <a href="/bitrix/admin/bitrix_secretsanta_admin.php?lang=<?= LANGUAGE_ID ?>">
                Servicii → Secret Santa
            </a>
            <div class="adm-info-message" style="margin-top:6px;">
                Evenimentul, participanții și repartizarea se administrează din pagina dedicată.
            </div>
        </td>
    </tr>
    <?php $tabControl->Buttons(); ?>
    <input type="submit" name="save" value="Salvează" class="adm-btn-save">
    <?php $tabControl->End(); ?>
</form>
<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/main/include/epilog_admin.php';
