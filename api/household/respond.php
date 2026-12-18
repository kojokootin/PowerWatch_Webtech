<?php

require_once __DIR__ . '/../lib/household.php';

householdApi('POST', false, function (PDO $database, array $me, array $input): array {
    $key = $input['inviteId'] ?? null;
    $id = is_int($key) || is_string($key)
        ? filter_var($key, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
    $accept = $input['accept'] ?? null;
    if ($id === false || !is_bool($accept)) {
        fail('Choose an invitation and whether to join.', 400);
    }

    $database->beginTransaction();
    $from = householdMembership($database, $me['user_id'], true);
    $find = $database->prepare(
        "SELECT i.household_id FROM household_invites i JOIN users u ON u.email = i.email
         WHERE i.id = ? AND u.id = ? AND i.status = 'pending'"
    );
    $find->execute([$id, $me['user_id']]);
    $target = $find->fetchColumn();
    if ($target === false) {
        throw new HouseholdError('Invitation not found.', 404);
    }
    $target = (int) $target;

    $lockIds = array_unique([$from['household_id'], $target]);
    sort($lockIds);
    foreach ($lockIds as $householdId) {
        lockHousehold($database, $householdId);
    }

    if ($accept && $from['household_id'] !== $target) {
        if ($from['role'] === 'manager') {
            $members = $database->prepare('SELECT user_id FROM household_members WHERE household_id = ? FOR UPDATE');
            $members->execute([$from['household_id']]);
            if (count($members->fetchAll()) > 1) {
                throw new HouseholdError('Remove other members from your household before joining another one.', 409);
            }
            $close = $database->prepare(
                "UPDATE household_invites SET status = 'declined' WHERE household_id = ? AND status = 'pending'"
            );
            $close->execute([$from['household_id']]);
            $unpair = $database->prepare(
                'UPDATE devices SET household_id = NULL, user_id = NULL, last_seen_at = NULL,
                 battery_pct = NULL, `signal` = NULL WHERE household_id = ?'
            );
            $unpair->execute([$from['household_id']]);
        }
        $managers = $database->prepare("SELECT user_id FROM household_members WHERE household_id = ? AND role = 'manager' FOR UPDATE");
        $managers->execute([$target]);
        if ($managers->fetchColumn() === false) {
            throw new HouseholdError('This household no longer has an active manager.', 409);
        }
        $move = $database->prepare(
            "UPDATE household_members SET household_id = ?, role = 'member', joined_at = CURRENT_TIMESTAMP
             WHERE user_id = ?"
        );
        $move->execute([$target, $me['user_id']]);
    }

    $result = $accept ? 'accepted' : 'declined';
    $update = $database->prepare("UPDATE household_invites SET status = ? WHERE id = ? AND status = 'pending'");
    $update->execute([$result, $id]);
    if ($update->rowCount() === 0) {
        throw new HouseholdError('Invitation not found.', 404);
    }
    $database->commit();

    return ['status' => $result];
});
