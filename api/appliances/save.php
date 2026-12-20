<?php
/**
 * Task 14.1 - add an appliance, or change one.
 *
 * Send an id to change an existing appliance; leave it out to add a new one.
 * The ranges match the CHECK constraints in the schema.
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../lib/response.php';
require_once __DIR__ . '/../lib/auth.php';
require_once __DIR__ . '/../lib/validate.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    fail('Use POST.', 405);
}

const APPLIANCE_CATEGORIES = ['cooling', 'cooking', 'lighting', 'entertainment', 'charging', 'other'];

$me = requireLogin();
$in = body();

$id = null;

if (isset($in['id']) && $in['id'] !== '' && $in['id'] !== null) {
    if (!is_int($in['id']) && !(is_string($in['id']) && ctype_digit($in['id']))) {
        fail('Enter a number for the appliance id.', 400, 'id');
    }

    $id = (int) $in['id'];
}

$name = text($in['name'] ?? null, 'name', 2, 60, 'Appliance name');

$category = $in['category'] ?? 'other';

if (!in_array($category, APPLIANCE_CATEGORIES, true)) {
    fail('Choose a category for this appliance.', 400, 'category');
}

$ratedPowerW = num($in['ratedPowerW'] ?? null, 'ratedPowerW', 1, 10000, 'Watts');

if ((int) $ratedPowerW != $ratedPowerW) {
    fail('Watts must be a whole number.', 400, 'ratedPowerW');
}

$ratedPowerW = (int) $ratedPowerW;

$hoursPerDay = num($in['hoursPerDay'] ?? null, 'hoursPerDay', 0, 24, 'Hours a day');

// The column is DECIMAL(4,1), so anything finer than a tenth would be rounded
// silently. Better to say so.
if (round($hoursPerDay, 1) != $hoursPerDay) {
    fail('Hours a day can have at most 1 decimal place.', 400, 'hoursPerDay');
}

$quantity = num($in['quantity'] ?? null, 'quantity', 1, 50, 'How many');

if ((int) $quantity != $quantity) {
    fail('How many must be a whole number.', 400, 'quantity');
}

$quantity = (int) $quantity;

try {
    $pdo = db();

    if ($id === null) {
        // 20 is plenty for a household and stops the list being flooded.
        $query = $pdo->prepare('SELECT COUNT(*) AS total FROM appliances WHERE user_id = ?');
        $query->execute([$me['user_id']]);

        if ((int) $query->fetch()['total'] >= 20) {
            fail('You can save up to 20 appliances. Delete one first.', 400);
        }

        $query = $pdo->prepare(
            // household_id is NOT NULL since task 16 (access sharing).
            'INSERT INTO appliances (user_id, household_id, name, category, rated_power_w, hours_per_day, quantity)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $query->execute([$me['user_id'], $me['household_id'], $name, $category, $ratedPowerW, $hoursPerDay, $quantity]);

        $id = (int) $pdo->lastInsertId();
        $created = true;
    } else {
        // user_id in the WHERE is what keeps one account out of another's rows.
        $query = $pdo->prepare('SELECT id FROM appliances WHERE id = ? AND user_id = ?');
        $query->execute([$id, $me['user_id']]);

        if ($query->fetch() === false) {
            fail('Appliance not found.', 404, 'id');
        }

        $query = $pdo->prepare(
            'UPDATE appliances
             SET name = ?, category = ?, rated_power_w = ?, hours_per_day = ?, quantity = ?
             WHERE id = ? AND user_id = ?'
        );
        $query->execute([$name, $category, $ratedPowerW, $hoursPerDay, $quantity, $id, $me['user_id']]);

        $created = false;
    }

    $query = $pdo->prepare('SELECT tariff_per_kwh FROM settings WHERE user_id = ?');
    $query->execute([$me['user_id']]);
    $row = $query->fetch();
    $tariff = $row === false ? 0.0 : (float) $row['tariff_per_kwh'];
} catch (PDOException $error) {
    error_log('PowerWatch appliance save: ' . $error->getMessage());
    fail('Could not save this appliance.', 500);
}

$kwhPerDay = $ratedPowerW * $hoursPerDay * $quantity / 1000;

ok([
    'id'              => $id,
    'created'         => $created,
    'name'            => $name,
    'category'        => $category,
    'ratedPowerW'     => $ratedPowerW,
    'hoursPerDay'     => (float) $hoursPerDay,
    'quantity'        => $quantity,
    'kwhPerDay'       => round($kwhPerDay, 2),
    'costPerDayGhs'   => round($kwhPerDay * $tariff, 2),
    'costPerMonthGhs' => round($kwhPerDay * $tariff * 30, 2),
    'message'         => $created ? 'Appliance added.' : 'Appliance saved.',
]);
