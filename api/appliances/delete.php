<?php

require_once __DIR__ . '/../lib/appliances.php';

applianceRequest('POST', function (PDO $database, int $householdId, array $input): array {
    $id = applianceId($input['applianceId'] ?? $input['id'] ?? null);
    $delete = $database->prepare('DELETE FROM appliances WHERE household_id = ? AND id = ?');
    $delete->execute([$householdId, $id]);
    if ($delete->rowCount() === 0) {
        throw new HouseholdError('Appliance not found.', 404);
    }

    return ['applianceId' => $id, 'id' => $id, 'deleted' => true];
});
