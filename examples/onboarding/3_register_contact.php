<?php

declare(strict_types=1);

/**
 * Step 3 - Register a contact in the list created in step 2.
 *
 * Environment:
 *   MG_API_TOKEN        (required)  API token from the developers dashboard
 *   MG_GROUP_ID         (optional)  list uid, if not passed as the first argument
 *   MG_CONTACT_PHONE    (optional)  phone number, if not passed as the second argument
 *   MG_CONTACT_FIRST_NAME, MG_CONTACT_LAST_NAME  (optional)
 *
 * Usage:
 *   MG_API_TOKEN='XX|...' php 3_register_contact.php <group_id> <phone>
 */

require __DIR__ . '/../../vendor/autoload.php';

use MessageGlobe\ApiConfig;
use MessageGlobe\Contacts\ContactRequest;
use MessageGlobe\Contacts\ContactsClient;
use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;

$token = getenv('MG_API_TOKEN') ?: 'XX|your-api-token';
$groupId = $argv[1] ?? (getenv('MG_GROUP_ID') ?: '');
$phone = $argv[2] ?? (getenv('MG_CONTACT_PHONE') ?: '');

if ($groupId === '' || $phone === '') {
    fwrite(STDERR, 'Usage: php 3_register_contact.php <group_id> <phone>' . PHP_EOL);
    fwrite(STDERR, '  (group_id is the list uid printed by 2_create_list.php)' . PHP_EOL);
    exit(1);
}

$client = new ContactsClient(new ApiConfig($token));

$contact = (new ContactRequest())
    ->phone($phone)
    ->firstName(getenv('MG_CONTACT_FIRST_NAME') ?: 'Jane')
    ->lastName(getenv('MG_CONTACT_LAST_NAME') ?: 'Doe');

try {
    $created = $client->create($groupId, $contact);

    echo 'Contact added to list ' . $groupId . PHP_EOL;
    echo '  contact uid: ' . $created->uid() . PHP_EOL;
    echo '  phone: ' . (string) $created->phone() . PHP_EOL;
    echo '  status: ' . (string) $created->status() . PHP_EOL;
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
