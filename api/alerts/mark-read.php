<?php
/**
 * Task 13.2 - mark one alert read, or all of them.
 *
 * Send {"id": 7} for one, or {"all": true} for every unread alert.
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

$all = ($in['all'] ?? false) === true;

try {
    $pdo = db();

    if ($all) {
        $query = $pdo->prepare('UPDATE alerts SET is_read = 1 WHERE user_id = ? AND is_read = 0');
        $query->execute([$me['user_id']]);
        $marked = $query->rowCount();
    } else {
        $id = $in['id'] ?? null;

        if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
            fail('Which alert? Send an id, or all: true.', 400, 'id');
        }

        $id = (int) $id;

        // user_id in the WHERE is what stops one account marking another's
        // alerts read; a row that is not this user's simply is not found.
        $query = $pdo->prepare('UPDATE alerts SET is_read = 1 WHERE id = ? AND user_id = ?');
        $query->execute([$id, $me['user_id']]);
        $marked = $query->rowCount();

        if ($marked === 0) {
            $query = $pdo->prepare('SELECT is_read FROM alerts WHERE id = ? AND user_id = ?');
            $query->execute([$id, $me['user_id']]);
            $row = $query->fetch();

            if ($row === false) {
                fail('Alert not found.', 404, 'id');
            }
        }
    }

    $query = $pdo->prepare('SELECT COUNT(*) AS unread FROM alerts WHERE user_id = ? AND is_read = 0');
    $query->execute([$me['user_id']]);
    $unreadCount = (int) $query->fetch()['unread'];
} catch (PDOException $error) {
    error_log('PowerWatch alerts mark read: ' . $error->getMessage());
    fail('Could not update your alerts.', 500);
}

ok([
    'marked'      => $marked,
    'unreadCount' => $unreadCount,
]);
