<?php
/**
 * Task 14.1 - remove an appliance.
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

$id = $in['id'] ?? null;

if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
    fail('Which appliance? Send its id.', 400, 'id');
}

$id = (int) $id;

try {
    // user_id in the WHERE means another account's appliance is simply not
    // found, rather than deleted.
    $query = db()->prepare('DELETE FROM appliances WHERE id = ? AND user_id = ?');
    $query->execute([$id, $me['user_id']]);

    if ($query->rowCount() === 0) {
        fail('Appliance not found.', 404, 'id');
    }
} catch (PDOException $error) {
    error_log('PowerWatch appliance delete: ' . $error->getMessage());
    fail('Could not delete this appliance.', 500);
}

ok([
    'id'      => $id,
    'message' => 'Appliance deleted.',
]);
