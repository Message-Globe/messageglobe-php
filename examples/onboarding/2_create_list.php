<?php

declare(strict_types=1);

/**
 * Step 2 - Create a contact list (group).
 *
 * Prints the new list uid; you pass it as the group_id in step 3.
 *
 * Environment:
 *   MG_API_TOKEN  (required)  API token from https://dashboard.messageglobe.com/developers
 *
 * Usage:
 *   MG_API_TOKEN='XX|...' php 2_create_list.php ["List name"]
 */

require __DIR__ . '/../../vendor/autoload.php';

use MessageGlobe\ApiConfig;
use MessageGlobe\Contacts\GroupsClient;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;

$token = getenv('MG_API_TOKEN') ?: 'XX|your-api-token';
$name = $argv[1] ?? 'My first list';

$client = new GroupsClient(new ApiConfig($token));

try {
    $group = $client->create($name);

    echo 'List created: ' . (string) $group->name() . PHP_EOL;
    echo '  list uid (group_id): ' . (string) $group->uid() . PHP_EOL;
    echo PHP_EOL;
    echo 'Next step: add a contact with' . PHP_EOL;
    echo '  php 3_register_contact.php ' . (string) $group->uid() . ' 393310000000' . PHP_EOL;
} catch (MessageGlobeExceptionInterface $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
