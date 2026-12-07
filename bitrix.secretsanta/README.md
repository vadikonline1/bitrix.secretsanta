# Secret Santa — modul Bitrix24 On-Prem

Modul local pentru organizarea unui schimb anonim de cadouri Secret Santa:
pagina publică de înscriere, extragere automată și notificări pe portal.

- **Module ID:** `bitrix.secretsanta`
- **Class:** `bitrix_secretsanta` (`install/index.php`)
- **Namespace:** `Bitrix\Secretsanta`
- **Tables:** `b_bitrix_secretsanta_*`
- **Version:** 1.0.0
- **Admin:** **Servicii → Secret Santa**
- **Public:** `/secretsanta/`

## Fluxul evenimentului

1. Administratorul configurează evenimentul pentru un an (implicit este creat
   evenimentul anului curent cu perioada **01.12 – 31.12**).
2. Utilizatorii autentificați deschid `/secretsanta/` și aleg **Particip** sau
   **Nu particip** în perioada de înscriere.
3. La ora limită din ultima zi de înscriere, agentul rulează extragerea:
   fiecare participant primește o altă persoană căreia îi oferă cadou în secret.
4. Imediat după extragere, sistemul trimite fiecărui participant o notificare
   pe portal cu numele persoanei, bugetul și detaliile evenimentului.
5. Pe data evenimentului, la ora configurată, participanții primesc o a doua
   notificare cu textul liber completat de administrator: data, ora, locația
   unde se adună și alte detalii.
6. Pagina publică afișează permanent starea înscrierii, iar după extragere
   arată persoana primită — doar utilizatorului autentificat.

## Pagina publică

- Cere autentificare Bitrix (redirecționează la `/auth/`).
- Afișează titlul, descrierea, perioada de înscriere, numărul de participanți și
  ziua evenimentului.
- Butoane **Particip** / **Nu particip** doar cât timp înscrierea este deschisă.
- Stări afișate: `upcoming`, `open`, `closed` (în așteptarea extragerii),
  `drawn`, `insufficient`.
- După extragere, participantul vede doar numele persoanei pe care o ajută;
  ceilalți participanți nu sunt afișați.
- Suportă `?year=YYYY` pentru a deschide un anume eveniment.

## Administrare

Tab-uri în **Servicii → Secret Santa**:

- **Eveniment** — titlu, descriere, perioada de înscriere, ora limită, buget,
  ziua evenimentului și textul liber pentru notificarea zilei evenimentului.
- **Participanți** — toate răspunsurile, cu nume, email, alegere și data
  actualizării.
- **Extrageri** — cine oferă cadou cui și dacă notificarea a fost trimisă.

Acțiuni disponibile:

- **Finalizează extragerea acum** — extrage imediat, chiar dacă perioada nu s-a
  încheiat (util pentru teste sau recuperare).
- **Șterge extragerea și redeschide** — șterge extragerile, resetează
  notificările și redeschide înscrierea. Dacă termenul a trecut, îl prelungește
  cu 7 zile ca agentul să nu extragă imediat din nou.
- **Retrimite notificările netrimise** — util dacă modulul `im` a fost
  indisponibil.
- **Trimite notificarea zilei evenimentului acum** — pentru test sau trimitere
  manuală.
- **Trimite notificare de test** — verifică livrarea către utilizatorul curent.

## Setări globale

**Setări → Module → Secret Santa** (sau link-ul din admin):

- **EVENT_NOTIFY_TIME** — ora la care se trimite notificarea zilei evenimentului
  (implicit `09:00`).
- **AUTO_DRAW** — extragere automată la finalul înscrierii (implicit `Y`).
- **NOTIFY_IM** — notificări prin modulul `im` + Pull (implicit `Y`).

## Extragere

Algoritmul este în `lib/Draw.php`:

1. se elimină duplicatele și ID-urile invalide;
2. lista de participanți este amestecată cu Fisher–Yates și `random_int()`;
3. fiecare participant primește următorul participant din ciclu, cu wrap-around.

Un singur ciclu garantează că:

- nimeni nu se extrage pe sine;
- fiecare participant dă exact un cadou;
- fiecare participant primește exact un cadou.

Sunt necesari cel puțin 2 participanți. Dacă sunt mai puțini, evenimentul este
marcat `insufficient` și administratorii primesc notificare.

## Notificări

- Se folosește `CIMNotify::Add` (notificări portal + push mobil) și
  `CPullStack::AddByUser` pentru actualizare live.
- Notificarea de extragere conține: numele persoanei, funcția (dacă există),
  bugetul recomandat, descrierea evenimentului, ziua evenimentului și linkul
  către `/secretsanta/?year=YYYY`.
- Notificarea zilei evenimentului conține textul liber `EVENT_DETAILS`.
- Fiecare notificare este marcată în bază (`NOTIFIED`, `EVENT_NOTIFIED`), deci
  agentul retrimite doar ce nu a ajuns.
- Log-ul ultimelor 100 de acțiuni este vizibil în tabul **Eveniment →
  Diagnostic** și în opțiunea `NOTIFY_LOG`.

## Agent

La instalare se creează agentul:

```
\Bitrix\Secretsanta\Agent::run();
```

Rulează la fiecare **15 minute** și:

1. extrage cadourile pentru evenimentele `open` a căror perioadă s-a încheiat
   (dacă `AUTO_DRAW = Y`);
2. retrimite notificările de extragere netrimise;
3. trimite notificările zilei evenimentului la ora configurată.

## Instalare

1. Copiați directorul `bitrix.secretsanta` în
   `/local/modules/bitrix.secretsanta` (recomandat) sau
   `/bitrix/modules/bitrix.secretsanta`.
2. Deschideți **Marketplace / Setări → Module** și instalați **Secret Santa**.
   Instalatorul:
   - creează tabelele `b_bitrix_secretsanta_*`;
   - creează grupul **Secret Santa** (`BITRIX_SECRETSANTA_GROUP`) cu acces la
     modul;
   - scrie stub-ul de admin `/bitrix/admin/bitrix_secretsanta_admin.php`;
   - scrie pagina publică `/secretsanta/index.php`;
   - înregistrează opțiunile implicite și agentul;
   - creează evenimentul anului curent cu perioada 01.12 – 31.12.
3. Adăugați linkul `/secretsanta/` în meniul public.
4. Deschideți **Servicii → Secret Santa** și completați detaliile.

Dezinstalarea șterge tabelele, stub-urile și folderul public `/secretsanta/`.

## Structură

```
bitrix.secretsanta/
├── .description.php
├── include.php                 # autoload clase
├── default_option.php
├── options.php                 # setări globale
├── admin/
│   ├── menu.php
│   └── pages/
│       ├── admin.php           # eveniment, participanți, extrageri
│       └── admin.css
├── install/
│   ├── index.php               # CModule installer
│   ├── version.php
│   ├── step.php / unstep.php
│   └── db/
│       ├── install.sql
│       └── uninstall.sql
├── lang/
│   ├── en/install/index.php
│   └── ro/install/index.php
├── lib/
│   ├── Agent.php
│   ├── AssignmentTable.php
│   ├── Draw.php
│   ├── EventService.php
│   ├── EventTable.php
│   ├── Notifier.php
│   ├── ParticipantTable.php
│   ├── Permissions.php
│   ├── Schema.php
│   └── Settings.php
├── public/
│   ├── index.php
│   ├── _view.php
│   └── style.css
└── tests/
    └── run-tests.php
```

## Cerințe

- Bitrix24 On-Prem (modulul `main`, `im`, opțional `pull`);
- PHP 8.1+;
- MySQL/MariaDB.

## Teste

```bash
php tests/run-tests.php
```

Testele verifică algoritmul de extragere: listă goală, un participant, doi
participanți, absența auto-extragerii, unicitatea destinatarilor și
randomizarea.

## Securitate

- Pagina publică cere autentificare și verifică `bitrix_sessid` la POST.
- Administrarea cere administrator de portal sau membru al grupului modulului.
- Numele persoanei primite este afișat doar utilizatorului autentificat.
- Interogările SQL folosesc ID-uri întregi și `forSql()` pentru valori text.
