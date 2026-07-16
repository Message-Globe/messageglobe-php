<?php

declare(strict_types=1);

/**
 * Example: send an SMS via the MessageGlobe REST API.
 *
 * Usage: php examples/send_sms.php
 * Set your token in the MG_SMS_TOKEN environment variable first.
 */

require __DIR__ . '/../vendor/autoload.php';

use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;
use MessageGlobe\Sms\SmsClient;
use MessageGlobe\Sms\SmsConfig;
use MessageGlobe\Sms\SmsMessage;

$token = getenv('MG_SMS_TOKEN') ?: 'XX|your-api-token';

$client = new SmsClient(new SmsConfig($token));

$message = (new SmsMessage())
    ->to('393612345678')
    ->from('YourName')
    ->message('This is a test message from the MessageGlobe PHP SDK')
    ->highQuality();

try {
    $response = $client->send($message);

    echo 'Sent! Message id: ' . $response->messageId() . PHP_EOL;

    foreach ($response->all() as $result) {
        printf(
            "  %s -> %s (%s), cost: %s%s",
            $result->recipient(),
            $result->status(),
            $result->messageId(),
            (string) $result->cost(),
            PHP_EOL
        );
    }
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
