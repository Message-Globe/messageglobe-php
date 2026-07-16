<?php

declare(strict_types=1);

/**
 * Step 5 - Send an email over MessageGlobe SMTP.
 *
 * MessageGlobe SMTP uses dashboard.messageglobe.com:465 (SSL), where the
 * username is your MessageGlobe login and the password is your API token.
 *
 * Environment:
 *   MG_API_TOKEN   (required)  API token (used as the SMTP password)
 *   MG_SMTP_USER   (required)  your MessageGlobe login username
 *   MG_EMAIL_FROM  (optional)  from address (default "no-reply@example.com")
 *   MG_EMAIL_TO    (optional)  recipient, if not passed as the first argument
 *
 * Usage:
 *   MG_API_TOKEN='XX|...' MG_SMTP_USER='you@yourlogin.com' php 5_send_email.php <to>
 */

require __DIR__ . '/../../vendor/autoload.php';

use MessageGlobe\Email\EmailClient;
use MessageGlobe\Email\EmailMessage;
use MessageGlobe\Email\SmtpConfig;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;

$token = getenv('MG_API_TOKEN') ?: 'XX|your-api-token';
$username = getenv('MG_SMTP_USER') ?: 'you@yourlogin.com';
$from = getenv('MG_EMAIL_FROM') ?: 'no-reply@example.com';
$to = $argv[1] ?? (getenv('MG_EMAIL_TO') ?: '');

if ($to === '') {
    fwrite(STDERR, 'Usage: php 5_send_email.php <to-address>' . PHP_EOL);
    exit(1);
}

// Preset for MessageGlobe SMTP: host dashboard.messageglobe.com, port 465, SSL.
$config = SmtpConfig::forMessageGlobe($username, $token, $from, 'YourApp');

$client = new EmailClient($config);

$message = (new EmailMessage())
    ->to($to)
    ->subject('Welcome to MessageGlobe')
    ->html('<h1>You are all set</h1><p>This email was sent through the MessageGlobe PHP SDK.</p>')
    ->text('You are all set. This email was sent through the MessageGlobe PHP SDK.');

try {
    $client->send($message);
    echo 'Email sent to ' . $to . '.' . PHP_EOL;
} catch (MessageGlobeExceptionInterface $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
