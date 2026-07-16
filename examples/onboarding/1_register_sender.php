<?php

declare(strict_types=1);

/**
 * Step 1 - Register a sender ID.
 *
 * The sender ID is submitted for approval. Once MessageGlobe approves it, you
 * can use it as the sender of your SMS messages on the HQ gateway.
 *
 * Environment:
 *   MG_API_TOKEN  (required)  API token from https://dashboard.messageglobe.com/developers
 *   MG_SENDER_ID  (optional)  desired sender name, 3-11 chars (default "YourName")
 *   MG_COMPANY, MG_TAX_CODE, MG_VAT_CODE, MG_ADDRESS, MG_CITY, MG_PROVINCE,
 *   MG_COUNTRY, MG_EMAIL, MG_PHONE, MG_PEC  (optional)  registration details
 *
 * Usage:
 *   MG_API_TOKEN='XX|...' php 1_register_sender.php
 */

require __DIR__ . '/../../vendor/autoload.php';

use MessageGlobe\ApiConfig;
use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;
use MessageGlobe\Senders\SenderIdRequest;
use MessageGlobe\Senders\SendersClient;

$token = getenv('MG_API_TOKEN') ?: 'XX|your-api-token';

$client = new SendersClient(new ApiConfig($token));

$request = (new SenderIdRequest())
    ->senderId(getenv('MG_SENDER_ID') ?: 'YourName')
    ->company(getenv('MG_COMPANY') ?: 'Your Company Srl')
    ->taxCode(getenv('MG_TAX_CODE') ?: 'ABCDEF12G34H567I')
    ->vatCode(getenv('MG_VAT_CODE') ?: '01234567890')
    ->address(getenv('MG_ADDRESS') ?: 'Via Roma 1')
    ->city(getenv('MG_CITY') ?: 'Roma')
    ->province(getenv('MG_PROVINCE') ?: 'RM')
    ->country(getenv('MG_COUNTRY') ?: 'IT')
    ->emailAddress(getenv('MG_EMAIL') ?: 'you@example.com')
    ->phone(getenv('MG_PHONE') ?: '391234567890')
    ->pecAddress(getenv('MG_PEC') ?: 'you@pec.example.com');

try {
    $sender = $client->create($request);

    echo 'Sender ID registered: ' . (string) $sender->senderId() . PHP_EOL;
    echo '  status: ' . (string) $sender->status() . ' (awaiting approval)' . PHP_EOL;
    echo PHP_EOL;
    echo 'Next step: create a list with 2_create_list.php' . PHP_EOL;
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
