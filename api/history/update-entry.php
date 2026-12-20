<?php
/**
 * Task 11.2 - edit a reading or a top-up.
 *
 * POST history/update-entry.php
 *   {"type": "reading", "id": 18, "meterKwh": 18990, "readingDate": "2026-11-25", "note": ""}
 *   {"type": "topup",   "id": 6,  "amountGhs": 120, "topupDate": "2026-11-20", "note": ""}
 *
 * A wrong reading breaks every figure after it, so an edit has to satisfy the
 * same rules as a new entry - and against both neighbours, not just the one
 * before it. Meter totals only go up, so the edited value must sit strictly
 * between the reading before it and the reading after it.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$me = requireLogin();
$in = body();

$type = $in['type'] ?? '';

if (!in_array($type, ['reading', 'topup'], true)) {
    fail('Choose whether this is a reading or a top-up.', 400, 'type');
}

$id = $in['id'] ?? null;

if (!is_numeric($id) || (int) $id != $id || (int) $id < 1) {
    fail('That entry could not be found.', 404, 'id');
}

$id = (int) $id;
$note = text($in['note'] ?? '', 'note', 0, 255, 'Note');

try {
    $database = db();
    $householdId = startHouseholdWrite($database, $me['user_id']);

    /* ----------------------------------------------------------- readings */

    if ($type === 'reading') {
        $query = $database->prepare('SELECT id, kwh, reading_date, source FROM readings WHERE id = ? AND user_id = ? AND household_id = ?');
        $query->execute([$id, $me['user_id'], $householdId]);
        $entry = $query->fetch();

        // Someone else's id must look exactly like one that does not exist.
        if ($entry === false) {
            fail('That entry could not be found.', 404, 'id');
        }

        if ($entry['source'] !== 'manual') {
            fail("Readings from the smart reader can't be edited.", 400, 'meterKwh');
        }

        $meterKwh = num($in['meterKwh'] ?? null, 'meterKwh', 0, 999999, 'Meter reading');
        twoDecimals($in['meterKwh'], 'meterKwh', 'Meter reading');
        $readingDate = dateNotFuture($in['readingDate'] ?? '', 'readingDate', 'Reading date');

        // The readings either side of where this one is moving to.
        $query = $database->prepare(
            'SELECT kwh, reading_date
             FROM readings
             WHERE household_id = ? AND id <> ? AND reading_date <= ?
             ORDER BY reading_date DESC, id DESC
             LIMIT 1'
        );
        $query->execute([$householdId, $id, $readingDate]);
        $before = $query->fetch();

        $query = $database->prepare(
            'SELECT kwh, reading_date
             FROM readings
             WHERE household_id = ? AND id <> ? AND reading_date >= ?
             ORDER BY reading_date ASC, id ASC
             LIMIT 1'
        );
        $query->execute([$householdId, $id, $readingDate]);
        $after = $query->fetch();

        if ($before && $meterKwh <= (float) $before['kwh']) {
            fail(
                'Must be higher than the reading before it ('
                . number_format((float) $before['kwh'], 2) . ' kWh). Meter totals only go up.',
                400,
                'meterKwh'
            );
        }

        if ($after && $meterKwh >= (float) $after['kwh']) {
            fail(
                'Must be lower than the reading after it ('
                . number_format((float) $after['kwh'], 2) . ' kWh). Meter totals only go up.',
                400,
                'meterKwh'
            );
        }

        // The same 100 kWh a day sanity check a new reading gets.
        if ($before) {
            $days = (int) (new DateTime($before['reading_date']))->diff(new DateTime($readingDate))->days;

            if ($days > 0 && (($meterKwh - (float) $before['kwh']) / $days) > 100) {
                fail('That is more than 100 kWh a day. Check the number.', 400, 'meterKwh');
            }
        }

        $query = $database->prepare(
            'UPDATE readings SET kwh = ?, reading_date = ?, note = ? WHERE id = ? AND user_id = ? AND household_id = ?'
        );
        $query->execute([$meterKwh, $readingDate, $note, $id, $me['user_id'], $householdId]);

        $database->commit();
        ok([
            'id'          => $id,
            'type'        => 'reading',
            'date'        => $readingDate,
            'value'       => $meterKwh,
            'note'        => $note,
            'source'      => $entry['source'],
        ]);
    }

    /* ------------------------------------------------------------ top-ups */

    $query = $database->prepare('SELECT id FROM topups WHERE id = ? AND user_id = ? AND household_id = ?');
    $query->execute([$id, $me['user_id'], $householdId]);

    if ($query->fetch() === false) {
        fail('That entry could not be found.', 404, 'id');
    }

    $amountGhs = num($in['amountGhs'] ?? null, 'amountGhs', 0.01, 2000, 'Amount');
    twoDecimals($in['amountGhs'] ?? null, 'amountGhs', 'Amount');
    $topupDate = dateNotFuture($in['topupDate'] ?? '', 'topupDate', 'Top-up date');

    $query = $database->prepare('SELECT opening_credit_at FROM settings WHERE household_id = ?');
    $query->execute([$householdId]);
    $settings = $query->fetch();

    if ($settings === false) {
        fail('Settings are missing for this account.', 404);
    }

    $openingDate = substr((string) $settings['opening_credit_at'], 0, 10);

    if ($openingDate !== '' && $topupDate < $openingDate) {
        fail(
            'Date cannot be before you started tracking (' . date('j M Y', strtotime($openingDate)) . ').',
            400,
            'topupDate'
        );
    }

    $query = $database->prepare(
        'UPDATE topups SET amount = ?, topup_date = ?, note = ? WHERE id = ? AND user_id = ? AND household_id = ?'
    );
    $query->execute([$amountGhs, $topupDate, $note, $id, $me['user_id'], $householdId]);

    $database->commit();
    ok([
        'id'     => $id,
        'type'   => 'topup',
        'date'   => $topupDate,
        'value'  => $amountGhs,
        'note'   => $note,
        'source' => 'manual',
    ]);
} catch (HouseholdError $error) {
    householdRequestError($database, $error);
} catch (PDOException $error) {
    if (isset($database) && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('PowerWatch update entry: ' . $error->getMessage());
    fail('Could not save your change.', 500);
}
