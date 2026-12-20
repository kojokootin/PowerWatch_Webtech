<?php

require_once __DIR__ . '/../lib/appliances.php';

applianceRequest('POST', function (PDO $database, int $householdId, array $input, int $userId): array {
    $rawId = $input['applianceId'] ?? $input['id'] ?? null;
    $id = $rawId === null || $rawId === '' ? null : applianceId($rawId);
    $name = text($input['name'] ?? null, 'name', 2, 60, 'Appliance name');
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

    $created = $id === null;
    if ($created) {
        $count = $database->prepare('SELECT COUNT(*) FROM appliances WHERE household_id = ?');
        $count->execute([$householdId]);
        if ((int) $count->fetchColumn() >= 20) {
            fail('You can save up to 20 appliances. Delete one first.', 400);
        }
        $save = $database->prepare(
            'INSERT INTO appliances (name, category, wattage, hours_per_day, quantity, household_id, user_id)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $save->execute([...$values, $householdId, $userId]);
        $id = (int) $database->lastInsertId();
    } else {
        $save = $database->prepare(
            'UPDATE appliances SET name = ?, category = ?, wattage = ?, hours_per_day = ?, quantity = ?
             WHERE household_id = ? AND id = ?'
        );
        $save->execute([...$values, $householdId, $id]);
        if ($save->rowCount() === 0) {
            $exists = $database->prepare('SELECT id FROM appliances WHERE household_id = ? AND id = ?');
            $exists->execute([$householdId, $id]);
            if ($exists->fetchColumn() === false) {
                throw new HouseholdError('Appliance not found.', 404);
            }
        }
    }

    $settings = $database->prepare('SELECT tariff_per_kwh FROM settings WHERE household_id = ?');
    $settings->execute([$householdId]);
    return [
        'applianceId' => $id,
        'id' => $id,
        'created' => $created,
        'name' => $name,
        'category' => $category,
        'ratedPowerW' => $power,
        'hoursPerDay' => $hours,
        'quantity' => $quantity,
        'message' => $created ? 'Appliance added.' : 'Appliance saved.',
    ] + applianceCostEstimate($power * $hours * $quantity / 1000, (float) $settings->fetchColumn());
});
