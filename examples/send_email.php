<?php

declare(strict_types=1);

/**
 * Example: send an email over SMTP.
 *
 * Usage: php examples/send_email.php
 * Configure the MG_SMTP_* environment variables first.
 */

require __DIR__ . '/../vendor/autoload.php';

use MessageGlobe\Email\EmailClient;
use MessageGlobe\Email\EmailMessage;
use MessageGlobe\Email\SmtpConfig;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;

$config = new SmtpConfig(
    getenv('MG_SMTP_HOST') ?: 'smtp.messageglobe.com',
    (int) (getenv('MG_SMTP_PORT') ?: 587),
    getenv('MG_SMTP_FROM') ?: 'no-reply@yourapp.com',
    'YourApp',
    getenv('MG_SMTP_USER') ?: null,
    getenv('MG_SMTP_PASS') ?: null,
    SmtpConfig::ENCRYPTION_TLS
);

$client = new EmailClient($config);

$message = (new EmailMessage())
    ->to('jane@example.com', 'Jane Doe')
    ->subject('Hello from the MessageGlobe PHP SDK')
    ->html('<h1>Hi Jane</h1><p>This email was sent via SMTP.</p>')
    ->text('Hi Jane, this email was sent via SMTP.');

try {
    $client->send($message);
    echo 'Email sent.' . PHP_EOL;
} catch (MessageGlobeExceptionInterface $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
