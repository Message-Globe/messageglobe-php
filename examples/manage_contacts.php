<?php

declare(strict_types=1);

/**
 * Example: create and delete a contact in a list.
 *
 * Usage: php examples/manage_contacts.php <group_id>
 * Set your token in the MG_API_TOKEN environment variable first.
 */

require __DIR__ . '/../vendor/autoload.php';

use MessageGlobe\ApiConfig;
use MessageGlobe\Contacts\ContactRequest;
use MessageGlobe\Contacts\ContactsClient;
use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;

$groupId = $argv[1] ?? '';
if ($groupId === '') {
    fwrite(STDERR, 'Usage: php examples/manage_contacts.php <group_id>' . PHP_EOL);
    exit(1);
}

$token = getenv('MG_API_TOKEN') ?: 'XX|your-api-token';

$client = new ContactsClient(new ApiConfig($token));

try {
    $contact = $client->create($groupId, (new ContactRequest())
        ->phone('393310000000')
        ->firstName('Jane')
        ->lastName('Doe'));

    echo 'Created contact ' . $contact->uid() . ' (' . (string) $contact->status() . ')' . PHP_EOL;

    // Remove it again.
    $client->delete($groupId, $contact->uid());
    echo 'Deleted contact ' . $contact->uid() . PHP_EOL;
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
