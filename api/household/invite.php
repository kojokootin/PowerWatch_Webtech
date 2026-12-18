<?php

require_once __DIR__ . '/../lib/household.php';
require_once __DIR__ . '/../lib/validate.php';

householdApi('POST', true, function (PDO $database, array $me, array $input): array {
    $email = email($input['email'] ?? null, 'email');
    $householdId = startHouseholdWrite($database, $me['user_id'], true);
    $member = $database->prepare(
        'SELECT u.id FROM users u JOIN household_members m ON u.id = m.user_id
         WHERE u.email = ? AND m.household_id = ?'
    );
    $member->execute([$email, $householdId]);
    if ($member->fetchColumn() !== false) {
        throw new HouseholdError('That account is already a member.', 409);
    }

    $query = $database->prepare('SELECT id FROM household_invites WHERE household_id = ? AND email = ?');
    $query->execute([$householdId, $email]);
    $prior = $query->fetchColumn();
    if ($prior === false) {
        $insert = $database->prepare('INSERT INTO household_invites (household_id, email) VALUES (?, ?)');
        $insert->execute([$householdId, $email]);
    } else {
        $update = $database->prepare("UPDATE household_invites SET status = 'pending' WHERE id = ?");
        $update->execute([$prior]);
    }
    $database->commit();

    return ['email' => $email, 'status' => 'pending'];
});
