<?php

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/response.php';

function recoveryTransport(): ?array
{
    $settings = appConfig();
    $base = rtrim($settings['app_url'] ?? '', '/');
    $parts = parse_url($base);
    if (!filter_var($base, FILTER_VALIDATE_URL) || $parts === false || isset($parts['user']) ||
        isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])
    ) {
        return null;
    }

    $outbox = $settings['reset_outbox'] ?? '';
    if ($outbox !== '') {
        if ($settings['environment'] === 'production') {
            return null;
        }
        $loopback = ['localhost', '127.0.0.1', '::1', '[::1]'];
        if (!in_array($parts['scheme'] ?? '', ['http', 'https'], true) ||
            !in_array($parts['host'] ?? '', $loopback, true) ||
            !in_array($_SERVER['REMOTE_ADDR'] ?? '', $loopback, true)
        ) {
            return null;
        }

        $directory = realpath($outbox);
        $webRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        $appRoot = dirname(__DIR__, 2);
        if ($directory === false || !is_dir($directory) || !is_writable($directory) ||
            $webRoot === false || $directory === $webRoot || str_starts_with($directory, $webRoot . DIRECTORY_SEPARATOR) ||
            $directory === $appRoot || str_starts_with($directory, $appRoot . DIRECTORY_SEPARATOR)
        ) {
            return null;
        }

        return ['base' => $base, 'outbox' => $directory];
    }

    $from = $settings['reset_mail_from'] ?? '';
    if (($parts['scheme'] ?? '') !== 'https' || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return null;
    }

    return ['base' => $base, 'from' => $from];
}

function sendResetLink(array $transport, string $email, string $token): bool
{
    // The fragment stays in the browser instead of entering the web access log.
    $url = $transport['base'] . '/reset-password.php#token=' . $token;
    $message = "A password reset was requested for your PowerWatch account.\n\n$url\n\n"
        . "This link expires in one hour and can be used once. If you did not request it, ignore this email.\n";

    if (isset($transport['outbox'])) {
        $path = @tempnam($transport['outbox'], 'powerwatch-reset-');
        if ($path === false) {
            return false;
        }
        if (dirname($path) !== $transport['outbox'] || !@chmod($path, 0600) ||
            @file_put_contents($path, "To: $email\nSubject: Reset your PowerWatch password\n\n$message") === false
        ) {
            @unlink($path);
            return false;
        }
        return true;
    }

    return @mail($email, 'Reset your PowerWatch password', $message, [
        'From' => $transport['from'],
        'Content-Type' => 'text/plain; charset=UTF-8'
    ]);
}

function resetPasswordInput(array $input): string
{
    $password = $input['newPassword'] ?? null;
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || str_contains($password, chr(0))) {
        fail('Use a password between 8 and 72 bytes.', 400, 'newPassword');
    }
    if ($password !== ($input['confirmPassword'] ?? null)) {
        fail("Passwords don't match.", 400, 'confirmPassword');
    }

    return $password;
}
