<?php

require_once __DIR__ . '/../lib/appliances.php';

applianceRequest('POST', function (PDO $database, int $userId, array $input): array {
    $id = array_key_exists('applianceId', $input) ? applianceId($input['applianceId']) : null;
    $name = text($input['name'] ?? null, 'name', 1, 60, 'Appliance name');
    $category = $input['category'] ?? 'other';
    if (!in_array($category, APPLIANCE_CATEGORIES, true)) {
        fail('Choose an appliance category.', 400, 'category');
    }

    $power = applianceInteger($input['ratedPowerW'] ?? null, 'ratedPowerW', 1, 10000, 'Power rating');
    $hours = num($input['hoursPerDay'] ?? null, 'hoursPerDay', 0, 24, 'Hours per day');
    if (abs($hours - round($hours, 1)) > 0.00000001) {
        fail('Hours per day can have at most one decimal place.', 400, 'hoursPerDay');
    }
    $quantity = applianceInteger($input['quantity'] ?? 1, 'quantity', 1, 50, 'Quantity');
    $values = [$name, $category, $power, round($hours, 1), $quantity];

    if ($id === null) {
        $save = $database->prepare(
            'INSERT INTO appliances (name, category, wattage, hours_per_day, quantity, user_id)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $save->execute([...$values, $userId]);
        return ['applianceId' => (int) $database->lastInsertId()];
    }

    $save = $database->prepare(
        'UPDATE appliances SET name = ?, category = ?, wattage = ?, hours_per_day = ?, quantity = ?
         WHERE user_id = ? AND id = ?'
    );
    $save->execute([...$values, $userId, $id]);
    if ($save->rowCount() === 0) {
        $exists = $database->prepare('SELECT id FROM appliances WHERE user_id = ? AND id = ?');
        $exists->execute([$userId, $id]);
        if ($exists->fetchColumn() === false) {
            fail('Appliance not found.', 404);
        }
    }

    return ['applianceId' => $id];
});
