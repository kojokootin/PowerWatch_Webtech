<?php
/**
 * Task 11.2 - delete a reading or a top-up.
 *
 * POST history/delete-entry.php   {"type": "reading", "id": 18}
 *
 * The oldest reading is the starting point every figure is measured from, so it
 * cannot be deleted. Readings that came from the smart reader cannot be deleted
 * either, for the same reason they cannot be edited.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';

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

try {
    $database = db();

    if ($type === 'reading') {
        $query = $database->prepare('SELECT id, source FROM readings WHERE id = ? AND user_id = ?');
        $query->execute([$id, $me['user_id']]);
        $entry = $query->fetch();

        if ($entry === false) {
            fail('That entry could not be found.', 404, 'id');
        }

        if ($entry['source'] === 'reader') {
            fail("Readings from the smart reader can't be deleted.", 400, 'id');
        }

        // The oldest reading is what everything else is measured from.
        $query = $database->prepare(
            'SELECT id FROM readings WHERE user_id = ? ORDER BY reading_date ASC, id ASC LIMIT 1'
        );
        $query->execute([$me['user_id']]);
        $oldest = $query->fetch();

        if ($oldest && (int) $oldest['id'] === $id) {
            fail('Your first reading cannot be deleted. Every figure is measured from it.', 400, 'id');
        }

        $query = $database->prepare('DELETE FROM readings WHERE id = ? AND user_id = ?');
        $query->execute([$id, $me['user_id']]);

        ok(['deleted' => true]);
    }

    $query = $database->prepare('SELECT id FROM topups WHERE id = ? AND user_id = ?');
    $query->execute([$id, $me['user_id']]);

    if ($query->fetch() === false) {
        fail('That entry could not be found.', 404, 'id');
    }

    $query = $database->prepare('DELETE FROM topups WHERE id = ? AND user_id = ?');
    $query->execute([$id, $me['user_id']]);

    ok(['deleted' => true]);
} catch (PDOException $error) {
    error_log('PowerWatch delete entry: ' . $error->getMessage());
    fail('Could not delete that entry.', 500);
}
