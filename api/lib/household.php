<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/response.php';

class HouseholdError extends RuntimeException {}

function householdMembership(PDO $database, int $userId, bool $lock = false): array
{
    $sql = 'SELECT household_id, role FROM household_members WHERE user_id = ?';
    $query = $database->prepare($lock ? $sql . ' FOR UPDATE' : $sql);
    $query->execute([$userId]);
    $membership = $query->fetch();
    if ($membership === false) {
        throw new HouseholdError('No household is assigned to this account.', 409);
    }

    return ['household_id' => (int) $membership['household_id'], 'role' => $membership['role']];
}

function createHomeHousehold(PDO $database, int $userId, string $username): int
{
    $insert = $database->prepare('INSERT INTO households (home_user_id, name) VALUES (?, ?)');
    $insert->execute([$userId, $username . ' household']);
    $id = (int) $database->lastInsertId();
    $attach = $database->prepare(
        "INSERT INTO household_members (user_id, household_id, role) VALUES (?, ?, 'manager')"
    );
    $attach->execute([$userId, $id]);

    return $id;
}

function assertHouseholdManager(array $membership): void
{
    if ($membership['role'] !== 'manager') {
        throw new HouseholdError('Only the household manager can do this.', 403);
    }
}

function lockHousehold(PDO $database, int $id): void
{
    $query = $database->prepare('SELECT id FROM households WHERE id = ? FOR UPDATE');
    $query->execute([$id]);
    if ($query->fetchColumn() === false) {
        throw new HouseholdError('Household not found.', 404);
    }
    $query->closeCursor();
}

function startHouseholdWrite(PDO $database, int $userId, bool $manager = false): int
{
    $database->beginTransaction();
    $membership = householdMembership($database, $userId, true);
    if ($manager) {
        assertHouseholdManager($membership);
    }
    lockHousehold($database, $membership['household_id']);

    return $membership['household_id'];
}

function householdRequestError(?PDO $database, RuntimeException $error): void
{
    if ($database !== null && $database->inTransaction()) {
        $database->rollBack();
    }
    if ($error instanceof HouseholdError) {
        fail($error->getMessage(), $error->getCode());
    }
    error_log('PowerWatch households: ' . $error->getMessage());
    if ($error instanceof PDOException && in_array($error->errorInfo[0] ?? '', ['42S02', '42S22'], true)) {
        fail('Import database/households.sql to enable household sharing.', 503);
    }
    fail('Could not complete the household request. Please try again.', 503);
}

function householdApi(string $method, bool $manager, callable $action): void
{
    header('Cache-Control: no-store');
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);
        fail("Use $method.", 405);
    }

    require_once __DIR__ . '/auth.php';
    $account = $manager ? requireManager() : requireLogin();
    $input = $method === 'POST' ? body() : [];
    $database = null;
    try {
        $database = db();
        ok($action($database, $account, $input));
    } catch (RuntimeException $error) {
        householdRequestError($database, $error);
    }
}
