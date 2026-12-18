<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/validate.php';

const READER_PULSES_PER_KWH = 1000;
const READER_DAILY_PULSE_LIMIT = 100 * READER_PULSES_PER_KWH;

class ReaderRequestError extends RuntimeException {}

function readerApi(string $method, bool $sessionRequired, callable $action): void
{
    header('Cache-Control: no-store');
    if ($_SERVER['REQUEST_METHOD'] !== $method) {
        header('Allow: ' . $method);
        fail("Use $method.", 405);
    }

    $userId = null;
    if ($sessionRequired) {
        require_once __DIR__ . '/auth.php';
        $userId = requireLogin()['user_id'];
    }
    $input = $method === 'POST' ? body() : [];

    $database = null;
    try {
        $database = db();
        ok($action($database, $userId, $input));
    } catch (ReaderRequestError $error) {
        if ($database !== null && $database->inTransaction()) {
            $database->rollBack();
        }
        fail($error->getMessage(), $error->getCode());
    } catch (PDOException $error) {
        if ($database !== null && $database->inTransaction()) {
            $database->rollBack();
        }
        error_log('PowerWatch reader: ' . $error->getMessage());
        if (in_array($error->errorInfo[0] ?? '', ['42S02', '42S22'], true)) {
            fail('Import database/smart_reader.sql to enable the smart reader.', 503);
        }
        fail('Could not complete the reader request. Please try again.', 503);
    }
}

function readerCode($input, string $field): string
{
    $code = strtoupper(text($input, $field, 1, 12, 'Device code'));
    if (!preg_match('/\A[A-Z0-9][A-Z0-9-]{0,11}\z/', $code)) {
        fail('Enter a valid device code.', 400, $field);
    }
    return $code;
}

function readerInteger($input, string $field, int $min, int $max, string $label): int
{
    if ((!is_int($input) && !is_string($input)) ||
        filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]) === false
    ) {
        fail("$label must be a whole number from $min to $max.", 400, $field);
    }
    return (int) $input;
}

function readerStartAccountWrite(PDO $database, int $userId): void
{
    $database->beginTransaction();
    // Match the lock used when recording a meter reading manually.
    $account = $database->prepare('SELECT id FROM users WHERE id = ? FOR UPDATE');
    $account->execute([$userId]);
    if ($account->fetchColumn() === false) {
        throw new ReaderRequestError('Account not found.', 404);
    }
    $account->closeCursor();
}

function pairedReader(PDO $database, int $userId, bool $lock = false): ?array
{
    $sql = 'SELECT id, user_id, device_code, last_seen_at, battery_pct, signal FROM devices WHERE user_id = ?';
    $query = $database->prepare($lock ? $sql . ' FOR UPDATE' : $sql);
    $query->execute([$userId]);
    return $query->fetch() ?: null;
}

function latestMeterReading(PDO $database, int $userId): ?array
{
    $query = $database->prepare(
        'SELECT kwh, reading_date, reading_at FROM readings
         WHERE user_id = ? ORDER BY reading_date DESC, id DESC LIMIT 1'
    );
    $query->execute([$userId]);
    return $query->fetch() ?: null;
}

function storeReaderReport(
    PDO $database, array $device, DateTimeImmutable $sentAt, int $pulses, int $battery, string $signal
): array {
    $userId = (int) $device['user_id'];
    $deviceId = (int) $device['id'];
    $timestamp = $sentAt->format('Y-m-d H:i:s.u');
    $day = $sentAt->format('Y-m-d');

    $duplicate = $database->prepare(
        'SELECT id, user_id, kwh, reader_pulses FROM readings WHERE reader_device_id = ? AND reading_at = ?'
    );
    $duplicate->execute([$deviceId, $timestamp]);
    $previous = $duplicate->fetch();
    if ($previous !== false) {
        if ((int) $previous['user_id'] !== $userId || (int) $previous['reader_pulses'] !== $pulses) {
            throw new ReaderRequestError('This report time is already in use.', 409);
        }
        return ['readingId' => (int) $previous['id'], 'lastKwh' => (float) $previous['kwh'], 'duplicate' => true];
    }

    $last = latestMeterReading($database, $userId);
    if ($last === null) {
        throw new ReaderRequestError('Add a starting meter reading before reporting.', 409);
    }
    if ($day < $last['reading_date'] || ($last['reading_at'] !== null && $timestamp <= $last['reading_at'])) {
        throw new ReaderRequestError('Report time must be after the latest meter reading.', 409);
    }

    $daily = $database->prepare(
        'SELECT COALESCE(SUM(reader_pulses), 0) FROM readings WHERE user_id = ? AND reading_date = ?'
    );
    $daily->execute([$userId, $day]);
    if ((int) $daily->fetchColumn() + $pulses > READER_DAILY_PULSE_LIMIT) {
        throw new ReaderRequestError('Reader usage cannot exceed 100 kWh per day.', 422);
    }

    $kwh = round((float) $last['kwh'] + $pulses / READER_PULSES_PER_KWH, 3);
    if ($kwh > 99999999.999) {
        throw new ReaderRequestError('The meter total exceeds the supported range.', 422);
    }
    $insert = $database->prepare(
        "INSERT INTO readings (user_id, reading_date, kwh, source, reading_at, reader_device_id, reader_pulses)
         VALUES (?, ?, ?, 'reader', ?, ?, ?)"
    );
    $insert->execute([$userId, $day, $kwh, $timestamp, $deviceId, $pulses]);
    $readingId = (int) $database->lastInsertId();

    $update = $database->prepare('UPDATE devices SET last_seen_at = ?, battery_pct = ?, signal = ? WHERE id = ?');
    $update->execute([gmdate('Y-m-d H:i:s'), $battery, $signal, $deviceId]);

    return ['readingId' => $readingId, 'lastKwh' => $kwh, 'duplicate' => false];
}
