<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}
?>
<div class="adm-info-message-wrap adm-info-message-green">
    <div class="adm-info-message">
        <div class="adm-info-message-title">Modulul Secret Santa a fost instalat.</div>
        <div class="adm-info-message-text">
            Au fost create tabelele, pagina publică <b>/secretsanta/</b> și pagina de administrare.<br><br>
            Pași următori:
            <ol>
                <li>Deschideți <b>Servicii → Secret Santa</b> și verificați evenimentul anului curent.</li>
                <li>Completați titlul, descrierea, perioada de înscriere, bugetul și detaliile zilei evenimentului.</li>
                <li>Adăugați în meniul public un link către <b>/secretsanta/</b>.</li>
                <li>Anunțați utilizatorii că se pot înscrie din pagina publică.</li>
            </ol>
            După Sfârșitul înscrierii votarea publică se oprește. În ziua următoare, dacă numărul participanților este par,
            sistemul face repartizarea în perechi și trimite notificările prin portal. Administratorul poate corecta voturile
            din tabul <b>Participanți</b>.
        </div>
    </div>
</div>
