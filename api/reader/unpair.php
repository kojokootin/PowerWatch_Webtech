<?php

require_once __DIR__ . '/../lib/reader.php';

readerApi('POST', true, function (PDO $database, int $userId): array {
    readerStartAccountWrite($database, $userId);
    $clear = $database->prepare(
        'UPDATE devices SET user_id = NULL, last_seen_at = NULL, battery_pct = NULL, signal = NULL WHERE user_id = ?'
    );
    $clear->execute([$userId]);
    $database->commit();

    return ['connected' => false];
});
