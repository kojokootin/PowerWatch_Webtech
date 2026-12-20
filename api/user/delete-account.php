<?php

require_once __DIR__ . '/../lib/auth.php';

header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

$account = requireLogin();
$input = body();
$password = $input['password'] ?? null;
if (!is_string($password) || $password === '' || strlen($password) > 72) {
    fail('Enter your current password.', 400, 'password');
}

$database = null;
try {
    $database = db();
    $userId = $account['user_id'];
    $householdId = startHouseholdWrite($database, $userId);
    $query = $database->prepare('SELECT password_hash, email FROM users WHERE id = ? FOR UPDATE');
    $query->execute([$userId]);
    $user = $query->fetch();
    if ($user === false || !password_verify($password, $user['password_hash'])) {
        $database->rollBack();
        fail('Your current password is incorrect.', 403, 'password');
    }

    $membership = householdMembership($database, $userId);
    if ($membership['role'] === 'manager') {
        $others = $database->prepare(
            'SELECT user_id FROM household_members WHERE household_id = ? AND user_id <> ? LIMIT 1 FOR UPDATE'
        );
        $others->execute([$householdId, $userId]);
        if ($others->fetchColumn() !== false) {
            throw new HouseholdError('Remove the other household members before deleting your account.', 409);
        }
    }

    $home = $database->prepare('DELETE FROM households WHERE home_user_id = ?');
    $home->execute([$userId]);
    $invites = $database->prepare('DELETE FROM household_invites WHERE email = ?');
    $invites->execute([$user['email']]);
    $delete = $database->prepare('DELETE FROM users WHERE id = ?');
    $delete->execute([$userId]);
    $database->commit();
} catch (RuntimeException $error) {
    householdRequestError($database, $error);
}

endSession();
ok(['deleted' => true]);
