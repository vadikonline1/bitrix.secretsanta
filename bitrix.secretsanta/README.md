# Secret Santa — modul Bitrix24 On-Prem

Modul local pentru organizarea unui schimb anonim de cadouri Secret Santa:
pagina publică de vot, repartizare automată în perechi și notificări pe portal.

- **Module ID:** `bitrix.secretsanta`
- **Class:** `bitrix_secretsanta` (`install/index.php`)
- **Namespace:** `Bitrix\Secretsanta`
- **Tables:** `b_bitrix_secretsanta_*`
- **Version:** 1.4.0
- **Admin:** **Servicii → Secret Santa** (doar **Setări** și **Participanți**)
- **Public:** `/secretsanta/`

## Fluxul evenimentului

1. Administratorul configurează evenimentul pentru un an (implicit este creat
   evenimentul anului curent cu perioada **01.12 – 31.12**).
2. Utilizatorii autentificați deschid `/secretsanta/` și aleg **Particip** sau
   **Nu particip**.
3. Votul poate fi schimbat de utilizator până la **Sfârșitul înscrierii**
   (data + ora limită). După acest moment pagina publică nu mai permite votarea.
4. După expirare, doar administratorul mai poate corecta voturile, din tabul
   **Participanți**.
5. **În ziua următoare** după Sfârșitul înscrierii, agentul face repartizarea
   dacă numărul participanților este **par**. Participanții sunt amestecați și
   împărțiți în perechi; fiecare pereche își schimbă cadouri (A ↔ B).
6. Imediat după repartizare, fiecare participant primește pe portal numele
   persoanei căreia îi oferă cadou, bugetul și detaliile evenimentului.
7. Pe data evenimentului, la ora configurată, participanții primesc o a doua
   notificare cu textul liber completat de administrator: data, ora, locația
   unde se adună și alte detalii.
8. Pagina publică afișează permanent starea înscrierii, iar după repartizare
   arată persoana primită — doar utilizatorului autentificat.

## Pagina publică

- Cere autentificare Bitrix (redirecționează la `/auth/`).
- Afișează titlul, descrierea, perioada de înscriere, numărul de participanți și
  ziua evenimentului.
- Butoane **Particip** / **Nu particip** doar cât timp înscrierea este deschisă.
- După **Sfârșitul înscrierii** butoanele dispar; votul nu mai poate fi schimbat
  din pagina publică.
- Stări afișate: `upcoming`, `open`, `closed` (în așteptarea repartizării),
  `drawn`, `insufficient`, `odd`, `hold`, `cancelled`.
- După repartizare, participantul vede doar numele persoanei pe care o ajută;
  ceilalți participanți nu sunt afișați.
- Suportă `?year=YYYY` pentru a deschide un anume eveniment.

## Administrare

Meniul **Servicii → Secret Santa** are exact două pagini:

- **Setări** — titlu, descriere, perioada de înscriere, ora limită, buget,
  ziua evenimentului și textul liber pentru notificarea zilei evenimentului.
  Aici se află și acțiunile de repartizare, diagnosticul și notificarea de test.
  Selectorul de ani afișează câte 3 ani cu navigare stânga/dreapta când există
  mai mult de 3 ani. CSS-ul adminului este inclus inline în pagină, deci nu
  depinde de un fișier extern.
- **Participanți** — voturile, cu nume, email, alegere și data actualizării,
  listați **câte 20 pe pagină**. Formularul de adăugare/modificare are căutare
  după nume sau email și filtrează utilizatorii de sistem. Administratorul poate
  schimba un vot oricând, inclusiv după Sfârșitul înscrierii, cu excepția cazului
  în care repartizarea este deja făcută.

Ambele pagini folosesc un dashboard **full-width**, cu hero, carduri de
statistici, taburi segmentate și un **grid de 12 coloane** pentru formulare.
Pe mobil, gridul se restrânge la o coloană, iar tabelul rămâne derulabil.

Setările globale de notificări rămân în **Setări → Module → Secret Santa**
(`options.php`), dar nu mai apar ca pagină separată în meniul modulului.

### Acțiuni disponibile

- **Finalizează repartizarea acum** — repartizează imediat, chiar dacă nu a
  sosit ziua următoare (util pentru teste sau recuperare). Necesită număr par de
  participanți.
- **Redeschide votarea** — dacă evenimentul a fost marcat `insufficient`,
  `odd` sau `hold` și perioada de înscriere este curentă, readuce statusul la
  `open`, astfel încât utilizatorii să poată vota din nou.
- **Șterge repartizarea (pentru corecturi)** — șterge perechile, resetează
  notificările de eveniment și pune evenimentul în starea `hold`. Adminul poate
  corecta voturile în **Participanți**, apoi poate finaliza din nou repartizarea.
- **Retrimite notificările netrimise** — util dacă modulul `im` a fost
  indisponibil.
- **Trimite notificarea zilei evenimentului acum** — pentru test sau trimitere
  manuală; retrimite tuturor participanților activi.
- **Trimite notificare de test** — verifică livrarea către utilizatorul curent.

## Setări globale

**Setări → Module → Secret Santa**:

- **EVENT_NOTIFY_TIME** — ora la care se trimite notificarea zilei evenimentului
  (implicit `09:00`).
- **AUTO_DRAW** — repartizare automată în ziua următoare după înscriere
  (implicit `Y`).
- **NOTIFY_IM** — notificări prin modulul `im` + Pull (implicit `Y`).
- **NOTIFY_EMAIL** — trimite și email către utilizator (implicit `Y`).

## Repartizare

Algoritmul este în `lib/Draw.php`:

1. se elimină duplicatele și ID-urile invalide;
2. dacă numărul participanților este mai mic de 2 sau **impar**, nu se face
   repartizarea;
3. lista de participanți este amestecată cu Fisher–Yates și `random_int()`;
4. participanții sunt împărțiți în perechi consecutive, iar fiecare pereche
   schimbă cadouri (A → B, B → A).

Rezultatul garantează că:

- numărul participanților este par;
- nimeni nu se extrage pe sine;
- fiecare participant dă exact un cadou;
- fiecare participant primește exact un cadou;
- fiecare cadou este schimbat în cadrul unei perechi mutuale.

Dacă sunt mai puțin de 2 participanți, evenimentul este marcat
`insufficient`. Dacă numărul este impar, este marcat `odd`. În ambele cazuri
administratorii primesc notificare, iar adminul poate corecta voturile din
**Participanți** și poate relansa repartizarea.

## Notificări

- Se folosește `CIMNotify::Add` (notificări portal + push mobil) și
  `CPullStack::AddByUser` pentru actualizare live.
- Se trimite și un **email** către utilizator, folosind șablonul
  `SECRETSANTA_NOTIFY`. Emailul este în format text și este derivat din
  mesajul portalului (BBCode-ul este convertit în text simplu).
- Șablonul de email este instalat automat. Dacă lipsește, modulul îl creează la
  prima trimitere. Emailul poate fi dezactivat din **NOTIFY_EMAIL**.
- Notificarea de repartizare conține: numele persoanei, funcția (dacă există),
  bugetul recomandat, descrierea evenimentului, ziua evenimentului și linkul
  către `/secretsanta/?year=YYYY`.
- Notificarea zilei evenimentului conține textul liber `EVENT_DETAILS`.
- Fiecare notificare este marcată în bază (`NOTIFIED`, `EVENT_NOTIFIED`), deci
  agentul retrimite doar ce nu a ajuns.
- Log-ul ultimelor 100 de acțiuni este vizibil în tabul **Setări →
  Diagnostic** și în opțiunea `NOTIFY_LOG`.

## Agent

La instalare se creează agentul:

```
\Bitrix\Secretsanta\Agent::run();
```

Rulează la fiecare **15 minute** și:

1. face repartizarea pentru evenimentele `open` la care a trecut ziua de
   Sfârșit înscriere (dacă `AUTO_DRAW = Y`);
2. retrimite notificările de repartizare netrimise;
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
   - creează șablonul de email `SECRETSANTA_NOTIFY` pentru site-urile active;
   - creează evenimentul anului curent cu perioada 01.12 – 31.12.
3. Adăugați linkul `/secretsanta/` în meniul public.
4. Deschideți **Servicii → Secret Santa → Setări** și completați detaliile.

Dezinstalarea șterge tabelele, stub-urile și folderul public `/secretsanta/`.

## Structură

```
bitrix.secretsanta/
├── .description.php
├── include.php                 # autoload clase
├── default_option.php
├── options.php                 # setări globale (Setări → Module)
├── admin/
│   ├── menu.php
│   └── pages/
│       ├── admin.php           # Setări + Participanți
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
│   ├── MailTemplates.php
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
    ├── mail-templates-test.php
    ├── notifier-test.php
    ├── pagination-test.php
    ├── render-view-test.php
    └── run-tests.php
```

## Cerințe

- Bitrix24 On-Prem (modulul `main`, `im`, opțional `pull`);
- PHP 8.1+;
- MySQL/MariaDB;
- mail configurat corect în Bitrix pentru notificările pe email.

## Teste

```bash
php tests/run-tests.php
php tests/render-view-test.php
php tests/pagination-test.php
php tests/notifier-test.php
php tests/mail-templates-test.php
```

Testele verifică algoritmul de repartizare (listă goală, un participant, număr
impar, două perechi, absența auto-repartizării, unicitatea destinatarilor,
perechile mutuale, randomizarea), randarea paginii publice cu datele
evenimentului (butoanele Particip / Nu particip), paginarea, instalarea
șabloanelor de email și conversia mesajelor BBCode în text simplu pentru email.

## Securitate

- Pagina publică cere autentificare și verifică `bitrix_sessid` la POST.
- După Sfârșitul înscrierii, pagina publică nu mai acceptă voturi.
- Doar administratorul poate modifica voturile după expirare.
- Administrarea cere administrator de portal sau membru al grupului modulului.
- Numele persoanei primite este afișat doar utilizatorului autentificat.
- Interogările SQL folosesc ID-uri întregi și `forSql()` pentru valori text.
