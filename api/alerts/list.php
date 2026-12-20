<?php
/**
 * Task 13.2 - the alerts raised for this user, newest first.
 *
 * unreadCount is what the header bell shows, so it is counted separately from
 * the list and is not affected by ?limit.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';

header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    header('Allow: GET');
    fail('Use GET.', 405);
}

require_once __DIR__ . '/../lib/auth.php';

$userId = requireLogin()['user_id'];

$unreadOnly = isset($_GET['unread']) && $_GET['unread'] === '1';

$limit = 50;

if (isset($_GET['limit'])) {
    if (!ctype_digit((string) $_GET['limit'])) {
        fail('limit must be a whole number.', 400, 'limit');
    }

    $limit = (int) $_GET['limit'];

    if ($limit < 1 || $limit > 100) {
        fail('limit must be between 1 and 100.', 400, 'limit');
    }
}

try {
    $pdo = db();

    $query = $pdo->prepare('SELECT COUNT(*) AS unread FROM alerts WHERE user_id = ? AND is_read = 0');
    $query->execute([$userId]);
    $unreadCount = (int) $query->fetch()['unread'];

    // LIMIT cannot be a placeholder with prepare-emulation off, so the value is
    // cast to int above and pasted in here.
    $sql = 'SELECT id, type, message, is_read, created_at
            FROM alerts
            WHERE user_id = ?'
        . ($unreadOnly ? ' AND is_read = 0' : '')
        . ' ORDER BY created_at DESC, id DESC
            LIMIT ' . $limit;

    $query = $pdo->prepare($sql);
    $query->execute([$userId]);
    $rows = $query->fetchAll();
} catch (PDOException $error) {
    error_log('PowerWatch alerts list: ' . $error->getMessage());
    fail('Could not load your alerts.', 500);
}

$alerts = [];

foreach ($rows as $row) {
    $alerts[] = [
        'id'      => (int) $row['id'],
        'type'    => $row['type'],
        'message' => $row['message'],
        'isRead'  => (bool) ((int) $row['is_read']),
        'date'    => date('j M Y', strtotime($row['created_at'])),
        'time'    => date('H:i', strtotime($row['created_at'])),
    ];
}

ok([
    'unreadCount' => $unreadCount,
    'alerts'      => $alerts,
]);
