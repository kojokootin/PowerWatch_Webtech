<?php

require_once __DIR__ . '/../lib/household.php';

householdApi('POST', true, function (PDO $database, array $me, array $input): array {
    $key = $input['userId'] ?? null;
    $memberId = is_int($key) || is_string($key)
        ? filter_var($key, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
    if ($memberId === false || $memberId === $me['user_id']) {
        fail('Choose another member to remove.', 400, 'userId');
    }

    $householdId = startHouseholdWrite($database, $me['user_id'], true);
    $home = $database->prepare('SELECT id FROM households WHERE home_user_id = ?');
    $home->execute([$memberId]);
    $homeId = $home->fetchColumn();
    if ($homeId === false) {
        throw new HouseholdError('Member not found.', 404);
    }

    $remove = $database->prepare(
        "UPDATE household_members SET household_id = ?, role = 'manager', joined_at = CURRENT_TIMESTAMP
         WHERE user_id = ? AND household_id = ? AND role = 'member'"
    );
    $remove->execute([$homeId, $memberId, $householdId]);
    if ($remove->rowCount() === 0) {
        throw new HouseholdError('Member not found.', 404);
    }
    $database->commit();

    return ['removed' => true];
});
