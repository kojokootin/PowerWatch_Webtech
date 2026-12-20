<?php

require_once __DIR__ . '/../lib/household.php';

householdApi('GET', false, function (PDO $database, array $me): array {
    $household = $database->prepare('SELECT name FROM households WHERE id = ?');
    $household->execute([$me['household_id']]);
    $name = $household->fetchColumn();

    $members = $database->prepare(
        'SELECT u.id AS userId, u.username, m.role
         FROM household_members m JOIN users u ON u.id = m.user_id
         WHERE m.household_id = ? ORDER BY m.role, u.username'
    );
    $members->execute([$me['household_id']]);

    $invites = $database->prepare(
        "SELECT i.id AS inviteId, h.name AS householdName
         FROM household_invites i JOIN households h ON h.id = i.household_id
         JOIN users u ON u.email = i.email
         WHERE u.id = ? AND i.status = 'pending' ORDER BY i.created_at DESC, i.id DESC"
    );
    $invites->execute([$me['user_id']]);

    return ['myRole' => $me['role'], 'householdName' => $name,
        'members' => $members->fetchAll(), 'invites' => $invites->fetchAll()];
});
