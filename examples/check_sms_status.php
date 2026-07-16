<?php

declare(strict_types=1);

/**
 * Example: check the status of a previously sent SMS.
 *
 * Usage: php examples/check_sms_status.php <message_id>
 */

require __DIR__ . '/../vendor/autoload.php';

use MessageGlobe\Exception\MessageGlobeExceptionInterface;
use MessageGlobe\Sms\SmsClient;
use MessageGlobe\Sms\SmsConfig;

$messageId = $argv[1] ?? '';
if ($messageId === '') {
    fwrite(STDERR, 'Usage: php examples/check_sms_status.php <message_id>' . PHP_EOL);
    exit(1);
}

$token = getenv('MG_SMS_TOKEN') ?: 'XX|your-api-token';

$client = new SmsClient(new SmsConfig($token));

try {
    $result = $client->status($messageId);

    echo 'Status:    ' . (string) $result->status() . PHP_EOL;
    echo 'Recipient: ' . (string) $result->recipient() . PHP_EOL;
    echo 'Updated:   ' . (string) $result->updatedAt() . PHP_EOL;
} catch (MessageGlobeExceptionInterface $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
