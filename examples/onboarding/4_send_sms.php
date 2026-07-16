<?php

declare(strict_types=1);

/**
 * Step 4 - Send an SMS.
 *
 * Uses the HQ gateway with your sender ID (registered in step 1). The recipient
 * can be the contact you added in step 3, or any number.
 *
 * Environment:
 *   MG_API_TOKEN  (required)  API token from the developers dashboard
 *   MG_SENDER_ID  (optional)  sender name (default "YourName") - must be approved
 *   MG_SMS_TO     (optional)  recipient, if not passed as the first argument
 *
 * Usage:
 *   MG_API_TOKEN='XX|...' php 4_send_sms.php <recipient> ["message"]
 */

require __DIR__ . '/../../vendor/autoload.php';

use MessageGlobe\ApiConfig;
use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;
use MessageGlobe\Sms\SmsClient;
use MessageGlobe\Sms\SmsMessage;

$token = getenv('MG_API_TOKEN') ?: 'XX|your-api-token';
$recipient = $argv[1] ?? (getenv('MG_SMS_TO') ?: '');
$text = $argv[2] ?? 'Hello from the MessageGlobe PHP SDK';

if ($recipient === '') {
    fwrite(STDERR, 'Usage: php 4_send_sms.php <recipient> ["message"]' . PHP_EOL);
    exit(1);
}

$client = new SmsClient(new ApiConfig($token));

$message = (new SmsMessage())
    ->to($recipient)
    ->from(getenv('MG_SENDER_ID') ?: 'YourName')
    ->messageAutoType($text) // picks plain/unicode automatically
    ->highQuality();

try {
    $response = $client->send($message);

    echo 'SMS sent.' . PHP_EOL;
    foreach ($response->all() as $result) {
        echo '  ' . (string) $result->recipient()
            . ' -> ' . (string) $result->status()
            . ' (id ' . $result->messageId() . ', cost ' . (string) $result->cost() . ')'
            . PHP_EOL;
    }
    echo PHP_EOL;
    echo 'Next step: send an email with 5_send_email.php' . PHP_EOL;
} catch (ApiException $e) {
    fwrite(STDERR, 'API error: ' . $e->getMessage() . PHP_EOL);
    foreach ($e->errors() as $field => $reason) {
        fwrite(STDERR, "  {$field}: {$reason}" . PHP_EOL);
    }
    exit(1);
} catch (MessageGlobeExceptionInterface $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
