<?php
/**
 * Task 13.1 - the alert rules.
 *
 * The levels that decide when each one fires are the user's own, saved by
 * api/settings/save.php. Email delivery is deliberately not built (13.3 was
 * dropped), so an alert lives only in the alerts table and is read by
 * api/alerts/list.php.
 */

/**
 * Raise any alert whose condition is true now.
 *
 * Returns the types it inserted. Conditions here are standing ones - low credit
 * stays low until a top-up - so the same type is raised at most once a day,
 * read or unread, instead of once per page load.
 */
function checkAlerts(PDO $pdo, int $userId, array $settings, array $figures): array
{
    $due = [];

    $lowCreditDays       = (int) ($settings['low_credit_days'] ?? 3);
    $budgetWarnPct       = (int) ($settings['budget_warn_pct'] ?? 80);
    $readingReminderDays = (int) ($settings['reading_reminder_days'] ?? 7);

    $daysLeft = $figures['estimatedDaysRemaining'] ?? null;

    if ($daysLeft !== null && $daysLeft <= $lowCreditDays) {
        $due['low_credit'] = $daysLeft === 0
            ? 'Your credit has run out. Top up to keep the lights on.'
            : sprintf(
                'Low credit: about %d day%s left (GH₵%s).',
                $daysLeft,
                $daysLeft === 1 ? '' : 's',
                number_format((float) ($figures['estimatedCreditGhs'] ?? 0), 2)
            );
    }

    $budgetPct = $figures['budgetUsedPct'] ?? null;

    // Only the higher of the two budget alerts, so one month's overspend does
    // not produce two warnings saying much the same thing.
    if ($budgetPct !== null && $budgetPct >= 100) {
        $due['budget_100'] = sprintf(
            'You have used all of your GH₵%s budget for %s (%s%%).',
            number_format((float) ($figures['monthlyBudgetGhs'] ?? 0), 2),
            $figures['periodLabel'] ?? 'this month',
            rtrim(rtrim(number_format((float) $budgetPct, 1, '.', ''), '0'), '.')
        );
    } elseif ($budgetPct !== null && $budgetPct >= $budgetWarnPct) {
        $due['budget_80'] = sprintf(
            'You have used %s%% of your GH₵%s budget for %s.',
            rtrim(rtrim(number_format((float) $budgetPct, 1, '.', ''), '0'), '.'),
            number_format((float) ($figures['monthlyBudgetGhs'] ?? 0), 2),
            $figures['periodLabel'] ?? 'this month'
        );
    }

    // Measured from today, not from the figures' as-of date, because the whole
    // point of this one is that the readings have stopped coming.
    $lastReadingDay = $figures['lastUpdated'] ?? null;

    if ($lastReadingDay !== null) {
        $today = new DateTimeImmutable('today', new DateTimeZone('Africa/Accra'));
        $since = (int) (new DateTimeImmutable($lastReadingDay, new DateTimeZone('Africa/Accra')))
            ->diff($today)->format('%r%a');

        if ($since >= $readingReminderDays) {
            $due['no_reading'] = sprintf(
                'No meter reading for %d days. Add one to keep your figures accurate.',
                $since
            );
        }
    }

    if ($due === []) {
        return [];
    }

    try {
        $query = $pdo->prepare(
            'SELECT DISTINCT type
             FROM alerts
             WHERE user_id = ? AND created_at >= NOW() - INTERVAL 1 DAY'
        );
        $query->execute([$userId]);

        foreach ($query->fetchAll() as $row) {
            unset($due[$row['type']]);
        }

        if ($due === []) {
            return [];
        }

        $insert = $pdo->prepare('INSERT INTO alerts (user_id, type, message) VALUES (?, ?, ?)');

        foreach ($due as $type => $message) {
            $insert->execute([$userId, $type, $message]);
        }
    } catch (PDOException $error) {
        // An alert is a nicety. If writing one fails, the dashboard it was
        // raised from must still load.
        error_log('PowerWatch alert rules: ' . $error->getMessage());

        return [];
    }

    return array_keys($due);
}
