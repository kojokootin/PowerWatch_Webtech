<?php

require_once __DIR__ . '/../lib/appliances.php';

applianceRequest('POST', function (PDO $database, int $userId, array $input): array {
    $id = applianceId($input['applianceId'] ?? null);
    $delete = $database->prepare('DELETE FROM appliances WHERE user_id = ? AND id = ?');
    $delete->execute([$userId, $id]);
    if ($delete->rowCount() === 0) {
        fail('Appliance not found.', 404);
    }

    return ['applianceId' => $id];
});
