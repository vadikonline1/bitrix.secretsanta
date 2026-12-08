<?php

namespace Bitrix\Secretsanta;

use Bitrix\Main\Application;
use Bitrix\Main\Type\Date as BitrixDate;
use Bitrix\Main\Type\DateTime as BitrixDateTime;

class EventService
{
    public const STATUS_OPEN = 'open';
    public const STATUS_DRAWN = 'drawn';
    public const STATUS_INSUFFICIENT = 'insufficient';
    public const STATUS_ODD = 'odd';
    public const STATUS_HOLD = 'hold';
    public const STATUS_CANCELLED = 'cancelled';

    public static function get(int $eventId): ?array
    {
        if ($eventId <= 0) {
            return null;
        }

        $connection = Application::getConnection();
        $row = $connection->query(
            'SELECT * FROM b_bitrix_secretsanta_event WHERE ID = '.$eventId.' LIMIT 1'
        )->fetch();

        return $row ?: null;
    }

    public static function forYear(int $year): ?array
    {
        if ($year < 2000 || $year > 2100) {
            return null;
        }

        $connection = Application::getConnection();
        $row = $connection->query(
            'SELECT * FROM b_bitrix_secretsanta_event WHERE EVENT_YEAR = '.$year.' LIMIT 1'
        )->fetch();

        return $row ?: null;
    }

    /**
     * Picks the event that matters now: an open/current one, otherwise the
     * nearest upcoming one, otherwise the latest past one.
     */
    public static function findCurrent(): ?array
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();
        $today = $helper->forSql(date('Y-m-d'));

        $row = $connection->query(
            "SELECT * FROM b_bitrix_secretsanta_event
             WHERE REG_START <= '".$today."' AND REG_END >= '".$today."'
             ORDER BY EVENT_YEAR DESC, ID DESC LIMIT 1"
        )->fetch();
        if ($row) {
            return $row;
        }

        $row = $connection->query(
            "SELECT * FROM b_bitrix_secretsanta_event
             WHERE REG_START > '".$today."'
             ORDER BY REG_START ASC, EVENT_YEAR ASC LIMIT 1"
        )->fetch();
        if ($row) {
            return $row;
        }

        $row = $connection->query(
            'SELECT * FROM b_bitrix_secretsanta_event ORDER BY EVENT_YEAR DESC, ID DESC LIMIT 1'
        )->fetch();

        return $row ?: null;
    }

    public static function defaultsForYear(int $year): array
    {
        return [
            'YEAR' => $year,
            'TITLE' => 'Secret Santa - Anul '.$year,
            'DESCRIPTION' => 'Secret Santa este un schimb de cadouri anonim. Înscrie-te în perioada de mai jos, iar după închiderea înscrierilor vei primi pe portal numele persoanei căreia îi oferi un cadou în secret.',
            'REG_START' => $year.'-12-01',
            'REG_END' => $year.'-12-31',
            'REG_END_TIME' => '23:59',
            'EVENT_DATE' => '',
            'EVENT_DETAILS' => '',
            'BUDGET' => '',
            'STATUS' => self::STATUS_OPEN,
        ];
    }

    /**
     * Returns the event for the year, creating it with the default
     * 01.12–31.12 period when it does not exist yet.
     */
    public static function ensureYear(int $year): array
    {
        if ($year < 2000 || $year > 2100) {
            throw new \InvalidArgumentException('Anul evenimentului trebuie să fie între 2000 și 2100.');
        }

        $event = self::forYear($year);
        if ($event) {
            return $event;
        }

        $defaults = self::defaultsForYear($year);
        $result = EventTable::add([
            'EVENT_YEAR' => $year,
            'TITLE' => $defaults['TITLE'],
            'DESCRIPTION' => $defaults['DESCRIPTION'],
            'REG_START' => new BitrixDate($defaults['REG_START'], 'Y-m-d'),
            'REG_END' => new BitrixDate($defaults['REG_END'], 'Y-m-d'),
            'REG_END_TIME' => $defaults['REG_END_TIME'],
            'STATUS' => self::STATUS_OPEN,
            'CREATED_AT' => new BitrixDateTime(),
            'UPDATED_AT' => new BitrixDateTime(),
        ]);

        if (! $result->isSuccess()) {
            $event = self::forYear($year);
            if ($event) {
                return $event;
            }

            throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
        }

        $created = self::get((int) $result->getId());
        if ($created) {
            return $created;
        }

        $defaults['EVENT_YEAR'] = $year;
        $defaults['ID'] = (int) $result->getId();

        return $defaults;
    }

    /**
     * @return array{ok:bool,message:string,id:int}
     */
    public static function saveEvent(array $data, ?int $eventId = null): array
    {
        $year = (int) ($data['YEAR'] ?? 0);
        if ($year < 2000 || $year > 2100) {
            return ['ok' => false, 'message' => 'Anul evenimentului trebuie să fie între 2000 și 2100.', 'id' => 0];
        }

        $title = trim((string) ($data['TITLE'] ?? ''));
        if ($title === '') {
            $title = 'Secret Santa - Anul '.$year;
        }

        $regStart = self::normalizeDate((string) ($data['REG_START'] ?? ''));
        $regEnd = self::normalizeDate((string) ($data['REG_END'] ?? ''));
        if ($regStart === null || $regEnd === null) {
            return ['ok' => false, 'message' => 'Completați date valide pentru perioada de înscriere.', 'id' => 0];
        }
        if ($regEnd < $regStart) {
            return ['ok' => false, 'message' => 'Data de sfârșit nu poate fi înaintea datei de început.', 'id' => 0];
        }

        $regEndTime = self::normalizeTime((string) ($data['REG_END_TIME'] ?? '23:59'), '23:59');
        $eventDate = self::normalizeDate((string) ($data['EVENT_DATE'] ?? ''));

        $existingByYear = self::forYear($year);
        if ($existingByYear && (! $eventId || (int) $existingByYear['ID'] !== $eventId)) {
            return ['ok' => false, 'message' => 'Există deja un eveniment pentru anul '.$year.'.', 'id' => 0];
        }

        $fields = [
            'EVENT_YEAR' => $year,
            'TITLE' => $title,
            'DESCRIPTION' => trim((string) ($data['DESCRIPTION'] ?? '')),
            'REG_START' => new BitrixDate($regStart, 'Y-m-d'),
            'REG_END' => new BitrixDate($regEnd, 'Y-m-d'),
            'REG_END_TIME' => $regEndTime,
            'EVENT_DATE' => $eventDate !== null ? new BitrixDate($eventDate, 'Y-m-d') : null,
            'EVENT_DETAILS' => trim((string) ($data['EVENT_DETAILS'] ?? '')),
            'BUDGET' => trim((string) ($data['BUDGET'] ?? '')),
            'UPDATED_AT' => new BitrixDateTime(),
        ];

        if ($eventId && $eventId > 0) {
            $event = self::get($eventId);
            if (! $event) {
                return ['ok' => false, 'message' => 'Evenimentul nu a fost găsit.', 'id' => 0];
            }

            $result = EventTable::update($eventId, $fields);
            if (! $result->isSuccess()) {
                return ['ok' => false, 'message' => implode('; ', $result->getErrorMessages()), 'id' => $eventId];
            }

            return ['ok' => true, 'message' => 'Evenimentul a fost salvat.', 'id' => $eventId];
        }

        $fields['STATUS'] = self::STATUS_OPEN;
        $fields['CREATED_AT'] = new BitrixDateTime();
        $result = EventTable::add($fields);

        if (! $result->isSuccess()) {
            return ['ok' => false, 'message' => implode('; ', $result->getErrorMessages()), 'id' => 0];
        }

        return ['ok' => true, 'message' => 'Evenimentul a fost creat.', 'id' => (int) $result->getId()];
    }

    public static function participantForUser(int $eventId, int $userId): ?array
    {
        if ($eventId <= 0 || $userId <= 0) {
            return null;
        }

        $connection = Application::getConnection();
        $row = $connection->query(
            'SELECT * FROM b_bitrix_secretsanta_participant WHERE EVENT_ID = '.$eventId.' AND USER_ID = '.$userId.' LIMIT 1'
        )->fetch();

        return $row ?: null;
    }

    /**
     * @return array{ok:bool,message:string}
     */
    public static function setParticipant(int $eventId, int $userId, string $participates): array
    {
        $participates = $participates === 'N' ? 'N' : 'Y';
        $event = self::get($eventId);

        if (! $event) {
            return ['ok' => false, 'message' => 'Evenimentul nu a fost găsit.'];
        }
        if ($userId <= 0) {
            return ['ok' => false, 'message' => 'Trebuie să fiți autentificat.'];
        }
        if (self::state($event) !== 'open') {
            return ['ok' => false, 'message' => 'Perioada de înscriere nu este deschisă.'];
        }

        $existing = self::participantForUser($eventId, $userId);
        $now = new BitrixDateTime();

        if ($existing) {
            $result = ParticipantTable::update((int) $existing['ID'], [
                'PARTICIPATES' => $participates,
                'EVENT_NOTIFIED' => 'N',
                'EVENT_NOTIFIED_AT' => null,
                'UPDATED_AT' => $now,
            ]);
        } else {
            $result = ParticipantTable::add([
                'EVENT_ID' => $eventId,
                'USER_ID' => $userId,
                'PARTICIPATES' => $participates,
                'EVENT_NOTIFIED' => 'N',
                'CREATED_AT' => $now,
                'UPDATED_AT' => $now,
            ]);
        }

        if (! $result->isSuccess()) {
            return ['ok' => false, 'message' => implode('; ', $result->getErrorMessages())];
        }

        return [
            'ok' => true,
            'message' => $participates === 'Y'
                ? 'Participarea a fost confirmată. Vei primi numele persoanei după închiderea înscrierilor.'
                : 'Ai ales să nu participi la Secret Santa.',
        ];
    }

    /**
     * Admin override: changes a participant's vote after the public
     * registration has closed. Blocked once allocations exist; the admin must
     * reset the allocation first.
     *
     * @return array{ok:bool,message:string}
     */
    public static function adminSetParticipant(int $eventId, int $userId, string $participates): array
    {
        $participates = $participates === 'N' ? 'N' : 'Y';
        $event = self::get($eventId);

        if (! $event) {
            return ['ok' => false, 'message' => 'Evenimentul nu a fost găsit.'];
        }
        if ((string) $event['STATUS'] === self::STATUS_DRAWN) {
            return [
                'ok' => false,
                'message' => 'Repartizarea a fost deja făcută. Ștergeți repartizarea din Setări pentru a putea modifica voturile.',
            ];
        }
        if ($userId <= 0) {
            return ['ok' => false, 'message' => 'Alegeți un utilizator valid.'];
        }

        $user = Notifier::user($userId);
        if (! empty($user['DELETED'])) {
            return ['ok' => false, 'message' => 'Utilizatorul selectat nu există.'];
        }

        $existing = self::participantForUser($eventId, $userId);
        $now = new BitrixDateTime();

        if ($existing) {
            $result = ParticipantTable::update((int) $existing['ID'], [
                'PARTICIPATES' => $participates,
                'EVENT_NOTIFIED' => 'N',
                'EVENT_NOTIFIED_AT' => null,
                'UPDATED_AT' => $now,
            ]);
        } else {
            $result = ParticipantTable::add([
                'EVENT_ID' => $eventId,
                'USER_ID' => $userId,
                'PARTICIPATES' => $participates,
                'EVENT_NOTIFIED' => 'N',
                'CREATED_AT' => $now,
                'UPDATED_AT' => $now,
            ]);
        }

        if (! $result->isSuccess()) {
            return ['ok' => false, 'message' => implode('; ', $result->getErrorMessages())];
        }

        Notifier::log('admin-participant', 'event='.$eventId.' user='.$userId.' '.$participates);

        $safeName = htmlspecialchars(Notifier::userName($user), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return [
            'ok' => true,
            'message' => 'Votul pentru '.$safeName.' a fost salvat ca '
                .($participates === 'Y' ? 'Participă' : 'Nu participă').'.',
        ];
    }

    /**
     * @return array{total:int,yes:int,no:int,assigned:int,notified:int}
     */
    public static function counts(int $eventId): array
    {
        $connection = Application::getConnection();
        $row = $connection->query(
            'SELECT COUNT(*) AS TOTAL,'
            ." SUM(CASE WHEN PARTICIPATES = 'Y' THEN 1 ELSE 0 END) AS YES_COUNT,"
            ." SUM(CASE WHEN PARTICIPATES = 'N' THEN 1 ELSE 0 END) AS NO_COUNT"
            .' FROM b_bitrix_secretsanta_participant WHERE EVENT_ID = '.$eventId
        )->fetch();

        $assignment = $connection->query(
            'SELECT COUNT(*) AS ASSIGNED,'
            ." SUM(CASE WHEN NOTIFIED = 'Y' THEN 1 ELSE 0 END) AS NOTIFIED_COUNT"
            .' FROM b_bitrix_secretsanta_assignment WHERE EVENT_ID = '.$eventId
        )->fetch();

        return [
            'total' => (int) ($row['TOTAL'] ?? 0),
            'yes' => (int) ($row['YES_COUNT'] ?? 0),
            'no' => (int) ($row['NO_COUNT'] ?? 0),
            'assigned' => (int) ($assignment['ASSIGNED'] ?? 0),
            'notified' => (int) ($assignment['NOTIFIED_COUNT'] ?? 0),
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function participants(int $eventId, bool $onlyParticipating = false): array
    {
        $connection = Application::getConnection();
        $sql = 'SELECT * FROM b_bitrix_secretsanta_participant WHERE EVENT_ID = '.$eventId;
        if ($onlyParticipating) {
            $sql .= " AND PARTICIPATES = 'Y'";
        }
        $sql .= ' ORDER BY PARTICIPATES DESC, UPDATED_AT DESC, ID ASC';

        return $connection->query($sql)->fetchAll() ?: [];
    }

    /**
     * Paginated participant list for the admin table.
     *
     * @return array{rows:array<int,array<string,mixed>>,total:int,page:int,pages:int,perPage:int,from:int,to:int}
     */
    public static function participantsPage(int $eventId, int $page = 1, int $perPage = 20, bool $onlyParticipating = false): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $connection = Application::getConnection();

        $where = 'EVENT_ID = '.$eventId;
        if ($onlyParticipating) {
            $where .= " AND PARTICIPATES = 'Y'";
        }

        $total = (int) $connection->queryScalar(
            'SELECT COUNT(*) FROM b_bitrix_secretsanta_participant WHERE '.$where
        );
        $pages = max(1, (int) ceil($total / $perPage));
        if ($page > $pages) {
            $page = $pages;
        }

        $offset = ($page - 1) * $perPage;
        $rows = $connection->query(
            'SELECT * FROM b_bitrix_secretsanta_participant WHERE '.$where
            .' ORDER BY PARTICIPATES DESC, UPDATED_AT DESC, ID ASC'
            .' LIMIT '.$offset.', '.$perPage
        )->fetchAll() ?: [];

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'perPage' => $perPage,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => min($total, $offset + count($rows)),
        ];
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function assignments(int $eventId): array
    {
        $connection = Application::getConnection();

        return $connection->query(
            'SELECT * FROM b_bitrix_secretsanta_assignment WHERE EVENT_ID = '.$eventId.' ORDER BY ID ASC'
        )->fetchAll() ?: [];
    }

    public static function assignmentForUser(int $eventId, int $userId): ?array
    {
        if ($eventId <= 0 || $userId <= 0) {
            return null;
        }

        $connection = Application::getConnection();
        $row = $connection->query(
            'SELECT * FROM b_bitrix_secretsanta_assignment WHERE EVENT_ID = '.$eventId
            .' AND GIVER_USER_ID = '.$userId.' LIMIT 1'
        )->fetch();

        return $row ?: null;
    }

    public static function registrationOpen(array $event, ?int $now = null): bool
    {
        if ((string) ($event['STATUS'] ?? '') !== self::STATUS_OPEN) {
            return false;
        }

        $start = strtotime(self::dateString($event['REG_START'] ?? '').' 00:00:00');
        $end = strtotime(
            self::dateString($event['REG_END'] ?? '').' '.self::normalizeTime((string) ($event['REG_END_TIME'] ?? '23:59'), '23:59').':59'
        );
        $now = $now ?? time();

        if ($start === false || $end === false) {
            return false;
        }

        return $now >= $start && $now <= $end;
    }

    public static function state(array $event): string
    {
        $status = strtolower((string) ($event['STATUS'] ?? self::STATUS_OPEN));

        if (in_array($status, [
            self::STATUS_DRAWN,
            self::STATUS_INSUFFICIENT,
            self::STATUS_ODD,
            self::STATUS_HOLD,
            self::STATUS_CANCELLED,
        ], true)) {
            return $status;
        }

        $start = strtotime(self::dateString($event['REG_START'] ?? '').' 00:00:00');
        $end = strtotime(
            self::dateString($event['REG_END'] ?? '').' '.self::normalizeTime((string) ($event['REG_END_TIME'] ?? '23:59'), '23:59').':59'
        );

        if ($start === false || $end === false) {
            return 'closed';
        }

        if (time() < $start) {
            return 'upcoming';
        }
        if (time() > $end) {
            return 'closed';
        }

        return 'open';
    }

    /**
     * The draw is made the day after the registration end date. On the end
     * date itself participants can no longer vote, but the allocation waits
     * for the next day.
     */
    public static function drawDayReached(array $event): bool
    {
        $end = self::dateString($event['REG_END'] ?? '');

        return $end !== '' && date('Y-m-d') > $end;
    }

    /**
     * Performs the draw. The registration must be over and the next day must
     * have arrived, unless $force is true (admin action).
     *
     * @return array{ok:bool,message:string,drawn:int,sent:int}
     */
    public static function finalize(int $eventId, bool $force = false, bool $notify = true): array
    {
        $event = self::get($eventId);
        if (! $event) {
            return ['ok' => false, 'message' => 'Evenimentul nu a fost găsit.', 'drawn' => 0, 'sent' => 0];
        }

        if ((string) $event['STATUS'] === self::STATUS_DRAWN && ! $force) {
            return ['ok' => true, 'message' => 'Repartizarea a fost deja făcută.', 'drawn' => 0, 'sent' => 0];
        }

        if (! $force && ! self::drawDayReached($event)) {
            return [
                'ok' => false,
                'message' => 'Repartizarea se face în ziua următoare după încheierea înscrierii.',
                'drawn' => 0,
                'sent' => 0,
            ];
        }

        $participants = self::participants($eventId, true);
        $userIds = array_map(static fn (array $row): int => (int) $row['USER_ID'], $participants);

        if (count($userIds) < 2) {
            self::clearAllocations($eventId);
            self::updateStatus($eventId, self::STATUS_INSUFFICIENT, null);
            Notifier::adminAlert(
                'Secret Santa - participanți insuficienți',
                'Evenimentul "'.$event['TITLE'].'" nu poate fi repartizat: sunt '.count($userIds).' participant(ă) înscris(ă). Este nevoie de cel puțin 2.'
            );

            return [
                'ok' => false,
                'message' => 'Nu sunt suficienți participanți (minimum 2). Evenimentul a fost marcat ca insuficient.',
                'drawn' => 0,
                'sent' => 0,
            ];
        }

        if (count($userIds) % 2 !== 0) {
            self::clearAllocations($eventId);
            self::updateStatus($eventId, self::STATUS_ODD, null);
            Notifier::adminAlert(
                'Secret Santa - număr impar de participanți',
                'Evenimentul "'.$event['TITLE'].'" nu poate fi repartizat: sunt '.count($userIds).' participanți, iar numărul trebuie să fie par. Administratorul poate modifica voturile din tabul Participanți.'
            );

            return [
                'ok' => false,
                'message' => 'Numărul participanților este impar ('.count($userIds).'). Repartizarea necesită un număr par. Modificați voturile în tabul Participanți și încercați din nou.',
                'drawn' => 0,
                'sent' => 0,
            ];
        }

        $assignments = Draw::assign($userIds);
        if ($assignments === []) {
            return ['ok' => false, 'message' => 'Repartizarea nu a putut fi generată.', 'drawn' => 0, 'sent' => 0];
        }

        $connection = Application::getConnection();
        $connection->startTransaction();

        try {
            $connection->queryExecute('DELETE FROM b_bitrix_secretsanta_assignment WHERE EVENT_ID = '.$eventId);
            $connection->queryExecute(
                "UPDATE b_bitrix_secretsanta_participant SET EVENT_NOTIFIED = 'N', EVENT_NOTIFIED_AT = NULL WHERE EVENT_ID = ".$eventId
            );
            $nowSql = $connection->getSqlHelper()->forSql(date('Y-m-d H:i:s'));
            $connection->queryExecute(
                "UPDATE b_bitrix_secretsanta_event SET STATUS = '".self::STATUS_DRAWN."'"
                .", DRAWN_AT = '".$nowSql."'"
                .", UPDATED_AT = '".$nowSql."'"
                .' WHERE ID = '.$eventId
            );

            foreach ($assignments as $giverId => $receiverId) {
                $result = AssignmentTable::add([
                    'EVENT_ID' => $eventId,
                    'GIVER_USER_ID' => (int) $giverId,
                    'RECEIVER_USER_ID' => (int) $receiverId,
                    'NOTIFIED' => 'N',
                    'CREATED_AT' => new BitrixDateTime(),
                ]);

                if (! $result->isSuccess()) {
                    throw new \RuntimeException(implode('; ', $result->getErrorMessages()));
                }
            }

            $connection->commitTransaction();
        } catch (\Throwable $exception) {
            $connection->rollbackTransaction();

            return [
                'ok' => false,
                'message' => 'Repartizarea a eșuat: '.$exception->getMessage(),
                'drawn' => 0,
                'sent' => 0,
            ];
        }

        Notifier::log('draw', 'event='.$eventId.' participants='.count($assignments));
        try {
            $sent = $notify ? self::notifyAssignments($eventId) : 0;
        } catch (\Throwable $exception) {
            Notifier::log('notify-error', 'event='.$eventId.' '.$exception->getMessage());
            $sent = 0;
        }

        return [
            'ok' => true,
            'message' => 'Repartizarea a fost finalizată pentru '.count($assignments).' participanți. Notificări trimise: '.$sent.'.',
            'drawn' => count($assignments),
            'sent' => $sent,
        ];
    }

    /**
     * Deletes the allocations and puts the event on hold, so the admin can
     * correct votes before running the allocation again. The agent does not
     * touch an event in the "hold" status.
     *
     * @return array{ok:bool,message:string}
     */
    public static function resetDraw(int $eventId): array
    {
        $event = self::get($eventId);
        if (! $event) {
            return ['ok' => false, 'message' => 'Evenimentul nu a fost găsit.'];
        }

        self::clearAllocations($eventId);

        $connection = Application::getConnection();
        $connection->queryExecute(
            "UPDATE b_bitrix_secretsanta_event SET STATUS = '".self::STATUS_HOLD."', DRAWN_AT = NULL, UPDATED_AT = '"
            .$connection->getSqlHelper()->forSql(date('Y-m-d H:i:s'))."' WHERE ID = ".$eventId
        );

        Notifier::log('reset-draw', 'event='.$eventId);

        return [
            'ok' => true,
            'message' => 'Repartizarea a fost ștearsă. Corectați voturile în tabul Participanți, apoi finalizați din nou repartizarea.',
        ];
    }

    /**
     * Puts the event back into the public voting state. Used when an earlier
     * agent run marked the event insufficient/odd, or after a hold, and the
     * admin has set a current registration period.
     *
     * @return array{ok:bool,message:string}
     */
    public static function reopenVoting(int $eventId): array
    {
        $event = self::get($eventId);
        if (! $event) {
            return ['ok' => false, 'message' => 'Evenimentul nu a fost găsit.'];
        }
        if ((string) $event['STATUS'] === self::STATUS_DRAWN) {
            return [
                'ok' => false,
                'message' => 'Repartizarea este deja făcută. Ștergeți repartizarea din Setări înainte de a redeschide votarea.',
            ];
        }

        self::clearAllocations($eventId);

        $connection = Application::getConnection();
        $connection->queryExecute(
            "UPDATE b_bitrix_secretsanta_event SET STATUS = '".self::STATUS_OPEN."', DRAWN_AT = NULL, UPDATED_AT = '"
            .$connection->getSqlHelper()->forSql(date('Y-m-d H:i:s'))."' WHERE ID = ".$eventId
        );

        Notifier::log('reopen-voting', 'event='.$eventId);

        return [
            'ok' => true,
            'message' => 'Votarea a fost redeschisă. Utilizatorii pot alege Particip / Nu particip dacă perioada de înscriere este curentă.',
        ];
    }

    /**
     * Sends the "who is your secret gift receiver" notification to every
     * participant that has not received it yet.
     */
    public static function notifyAssignments(int $eventId): int
    {
        if (! Settings::notificationsEnabled()) {
            return 0;
        }

        $event = self::get($eventId);
        if (! $event) {
            return 0;
        }

        $rows = AssignmentTable::getList([
            'filter' => ['=EVENT_ID' => $eventId, '=NOTIFIED' => 'N'],
            'order' => ['ID' => 'ASC'],
        ])->fetchAll();

        $sent = 0;

        foreach ($rows as $row) {
            $giver = Notifier::user((int) $row['GIVER_USER_ID']);
            $receiver = Notifier::user((int) $row['RECEIVER_USER_ID']);

            $delivered = Notifier::assignment($event, $row, $giver, $receiver)
                || ! empty($giver['DELETED']);

            if ($delivered) {
                AssignmentTable::update((int) $row['ID'], [
                    'NOTIFIED' => 'Y',
                    'NOTIFIED_AT' => new BitrixDateTime(),
                ]);
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Sends the event-day text (date, time, location, other details) to every
     * participating user, once per event. Runs on EVENT_DATE at the configured
     * notification time, unless $force is used from the admin panel.
     */
    public static function notifyEventDay(int $eventId, bool $force = false): int
    {
        if (! Settings::notificationsEnabled()) {
            return 0;
        }

        $event = self::get($eventId);
        if (! $event) {
            return 0;
        }

        $eventDate = self::dateString($event['EVENT_DATE'] ?? '');
        if ($eventDate === '') {
            return 0;
        }

        if (! $force) {
            if ((string) $event['STATUS'] !== self::STATUS_DRAWN) {
                return 0;
            }

            $notifyAt = strtotime($eventDate.' '.Settings::eventNotifyTime().':00');
            if ($notifyAt === false || time() < $notifyAt) {
                return 0;
            }
        }

        $filter = [
            '=EVENT_ID' => $eventId,
            '=PARTICIPATES' => 'Y',
        ];
        if (! $force) {
            $filter['=EVENT_NOTIFIED'] = 'N';
        }

        $rows = ParticipantTable::getList([
            'filter' => $filter,
            'order' => ['ID' => 'ASC'],
        ])->fetchAll();

        $sent = 0;

        foreach ($rows as $row) {
            $userId = (int) $row['USER_ID'];
            $assignment = self::assignmentForUser($eventId, $userId);
            $receiver = $assignment ? Notifier::user((int) $assignment['RECEIVER_USER_ID']) : null;

            $delivered = Notifier::eventDay($event, $row, $receiver) || ! empty(Notifier::user($userId)['DELETED']);

            if ($delivered) {
                ParticipantTable::update((int) $row['ID'], [
                    'EVENT_NOTIFIED' => 'Y',
                    'EVENT_NOTIFIED_AT' => new BitrixDateTime(),
                ]);
                $sent++;
            }
        }

        return $sent;
    }

    /**
     * Agent entry point: draws when the registration is over and retries
     * pending notifications.
     *
     * @return array<int,string>
     */
    public static function runAutomation(): array
    {
        $events = EventTable::getList([
            'filter' => ['@STATUS' => [self::STATUS_OPEN, self::STATUS_DRAWN]],
            'order' => ['EVENT_YEAR' => 'ASC', 'ID' => 'ASC'],
        ])->fetchAll();

        $report = [];

        foreach ($events as $row) {
            $event = self::get((int) $row['ID']) ?: $row;
            $eventId = (int) $event['ID'];

            if ((string) $event['STATUS'] === self::STATUS_OPEN
                && Settings::autoDraw()
                && self::drawDayReached($event)
            ) {
                $result = self::finalize($eventId, false, true);
                $report[] = 'event '.(int) ($event['EVENT_YEAR'] ?? 0).': '.$result['message'];
                $event = self::get($eventId) ?: $event;
            }

            if ((string) $event['STATUS'] === self::STATUS_DRAWN) {
                try {
                    $sent = self::notifyAssignments($eventId);
                    if ($sent > 0) {
                        $report[] = 'event '.(int) ($event['EVENT_YEAR'] ?? 0).': '.$sent.' notificări de repartizare.';
                    }
                } catch (\Throwable $exception) {
                    Notifier::log('notify-error', 'event='.$eventId.' assignments '.$exception->getMessage());
                }

                try {
                    $eventSent = self::notifyEventDay($eventId);
                    if ($eventSent > 0) {
                        $report[] = 'event '.(int) ($event['EVENT_YEAR'] ?? 0).': '.$eventSent.' notificări pentru ziua evenimentului.';
                    }
                } catch (\Throwable $exception) {
                    Notifier::log('notify-error', 'event='.$eventId.' event-day '.$exception->getMessage());
                }
            }
        }

        if ($report !== []) {
            Notifier::log('agent', implode(' | ', $report));
        }

        return $report;
    }

    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'open' => 'Înscriere deschisă',
            'upcoming' => 'Înscrierea nu a început',
            'closed' => 'Înscriere încheiată — repartizarea se face în ziua următoare',
            'drawn' => 'Repartizare finalizată',
            'insufficient' => 'Participanți insuficienți',
            'odd' => 'Număr impar de participanți',
            'hold' => 'Repartizare în pregătire',
            'cancelled' => 'Anulat',
            default => $status,
        };
    }

    public static function periodLabel(array $event): string
    {
        $start = self::dateString($event['REG_START'] ?? '');
        $end = self::dateString($event['REG_END'] ?? '');
        $time = self::normalizeTime((string) ($event['REG_END_TIME'] ?? '23:59'), '23:59');

        if ($start === '' || $end === '') {
            return '—';
        }

        return self::formatDate($start).' – '.self::formatDate($end).', până la ora '.$time;
    }

    public static function formatDate(?string $date): string
    {
        $date = trim((string) $date);
        if ($date === '') {
            return '';
        }

        $timestamp = strtotime($date);

        return $timestamp === false ? $date : date('d.m.Y', $timestamp);
    }

    public static function dateString($value): string
    {
        if ($value instanceof BitrixDateTime || $value instanceof BitrixDate) {
            return $value->format('Y-m-d');
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return substr(trim((string) $value), 0, 10);
    }

    public static function dateTimeString($value): string
    {
        if ($value instanceof BitrixDateTime || $value instanceof BitrixDate) {
            return $value->format('Y-m-d H:i:s');
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        return trim((string) $value);
    }

    public static function normalizeDate(?string $value): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        foreach (['Y-m-d', 'd.m.Y', 'd-m-Y', 'Y/m/d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!'.$format, $value);
            if ($date instanceof \DateTimeImmutable && $date->format($format) === $value) {
                return $date->format('Y-m-d');
            }
        }

        $timestamp = strtotime($value);

        return $timestamp === false ? null : date('Y-m-d', $timestamp);
    }

    public static function normalizeTime(?string $value, string $default = '23:59'): string
    {
        $value = trim((string) $value);

        if (preg_match('/^(\d{1,2}):([0-5]\d)$/', $value, $matches)) {
            $hour = (int) $matches[1];
            if ($hour >= 0 && $hour <= 23) {
                return sprintf('%02d:%s', $hour, $matches[2]);
            }
        }

        return $default;
    }

    private static function clearAllocations(int $eventId): void
    {
        $connection = Application::getConnection();
        $connection->queryExecute('DELETE FROM b_bitrix_secretsanta_assignment WHERE EVENT_ID = '.$eventId);
        $connection->queryExecute(
            "UPDATE b_bitrix_secretsanta_participant SET EVENT_NOTIFIED = 'N', EVENT_NOTIFIED_AT = NULL WHERE EVENT_ID = ".$eventId
        );
    }

    private static function updateStatus(int $eventId, string $status, ?string $drawnAt): void
    {
        $connection = Application::getConnection();
        $helper = $connection->getSqlHelper();

        $connection->queryExecute(
            "UPDATE b_bitrix_secretsanta_event SET STATUS = '".$helper->forSql($status)."'"
            .', DRAWN_AT = '.($drawnAt !== null ? "'".$helper->forSql($drawnAt)."'" : 'NULL')
            .", UPDATED_AT = '".$helper->forSql(date('Y-m-d H:i:s'))."'"
            .' WHERE ID = '.$eventId
        );
    }
}
