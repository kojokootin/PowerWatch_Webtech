<?php

require_once __DIR__ . '/../lib/appliance-readers.php';
require_once __DIR__ . '/../lib/appliances.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    readerApi('GET', true, static function (PDO $database, int $userId): array {
        $membership = householdMembership($database, $userId);
        return [
            'canManage' => $membership['role'] === 'manager',
            'appliances' => array_map(static fn(array $row): array => [
                'id' => (int) $row['id'],
                'name' => $row['name'],
                'hasReader' => (bool) $row['has_reader'],
            ], applianceReaderSources($database, $membership['household_id'])),
        ];
    });
    return;
}

readerApi('POST', true, static function (PDO $database, int $userId, array $input): array {
    $id = applianceId($input['applianceId'] ?? null);
    $action = $input['action'] ?? null;
    if (!in_array($action, ['add', 'remove'], true)) {
        throw new ReaderRequestError('Choose whether to add or remove a reader.', 400);
    }

    $householdId = startHouseholdWrite($database, $userId, true);
    $appliance = $database->prepare('SELECT id FROM appliances WHERE id = ? AND household_id = ?');
    $appliance->execute([$id, $householdId]);
    if (!$appliance->fetchColumn()) {
        throw new ReaderRequestError('That appliance is not in your household.', 404);
    }
    $save = $database->prepare($action === 'add'
        ? 'INSERT INTO appliance_readers (appliance_id) VALUES (?) ON DUPLICATE KEY UPDATE appliance_id = appliance_readers.appliance_id'
        : 'DELETE FROM appliance_readers WHERE appliance_id = ?');
    $save->execute([$id]);
    $database->commit();

    return ['applianceId' => $id, 'hasReader' => $action === 'add'];
});
