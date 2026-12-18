<?php

require_once __DIR__ . '/../lib/reader.php';

readerApi('POST', false, function (PDO $database, ?int $userId, array $input): array {
    $code = readerCode($input['device_code'] ?? null, 'device_code');
    $key = $input['key'] ?? null;
    $lookup = $database->prepare('SELECT id, household_id, api_key_hash FROM devices WHERE device_code = ?');
    $lookup->execute([$code]);
    $device = $lookup->fetch();
    if (!is_string($key) || strlen($key) > 72 || $device === false ||
        !password_verify($key, $device['api_key_hash'])
    ) {
        fail('Invalid reader credentials.', 401);
    }
    if ($device['household_id'] === null) {
        return ['accepted' => false];
    }

    $pulses = readerInteger($input['pulses'] ?? null, 'pulses', 0, READER_DAILY_PULSE_LIMIT, 'Pulses');
    $battery = readerInteger($input['battery_pct'] ?? null, 'battery_pct', 0, 100, 'Battery');
    $signal = $input['signal'] ?? null;
    if (!in_array($signal, ['good', 'fair', 'poor'], true)) {
        fail('Signal must be good, fair, or poor.', 400, 'signal');
    }

    $stamp = $input['sent_at'] ?? null;
    if (!is_string($stamp) || !preg_match('/\A([0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}:[0-9]{2})(?:\.([0-9]{1,6}))?Z\z/', $stamp, $parts)) {
        fail('Send an ISO 8601 UTC timestamp ending in Z.', 400, 'sent_at');
    }
    $normalized = $parts[1] . '.' . str_pad($parts[2] ?? '', 6, '0');
    $sentAt = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s.u', $normalized, new DateTimeZone('UTC'));
    if ($sentAt === false || $sentAt->format('Y-m-d\TH:i:s.u') !== $normalized ||
        $sentAt->getTimestamp() > time() + 60
    ) {
        fail('Send a valid timestamp no later than one minute from now.', 400, 'sent_at');
    }

    $householdId = (int) $device['household_id'];
    $database->beginTransaction();
    lockHousehold($database, $householdId);
    $paired = pairedReader($database, $householdId, true);
    if ($paired === null || (int) $paired['id'] !== (int) $device['id']) {
        $database->rollBack();
        return ['accepted' => false];
    }

    $result = storeReaderReport($database, $paired, $sentAt, $pulses, $battery, $signal);
    $database->commit();

    return ['accepted' => true] + $result;
});
