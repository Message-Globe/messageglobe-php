# MessageGlobe PHP SDK

A lightweight, framework-agnostic PHP SDK for [MessageGlobe](https://messageglobe.com):

- **Send SMS** through the MessageGlobe REST API (v3).
- **Manage contacts** (create / delete) through the REST API (v3).
- **Send email** over SMTP.

It has no framework or CMS dependencies and drops cleanly into Laravel, Symfony, WordPress, or plain PHP.

A single API token (copied from the [developers dashboard](https://dashboard.messageglobe.com/developers))
authorises all REST features — SMS and Contacts. Email is configured separately over SMTP.

## Requirements

- PHP **7.4+**
- `ext-curl` and `ext-json` (for SMS)
- [`phpmailer/phpmailer`](https://github.com/PHPMailer/PHPMailer) (pulled in automatically, for email)

## Installation

```bash
composer require messageglobe/sdk
```

## Quick start

You can use the unified facade, or the SMS / email clients on their own.

```php
use MessageGlobe\MessageGlobe;
use MessageGlobe\Sms\SmsMessage;
use MessageGlobe\Contacts\ContactRequest;
use MessageGlobe\Email\EmailMessage;

$mg = MessageGlobe::create([
    // Copy your token from https://dashboard.messageglobe.com/developers.
    // This one token powers both sms() and contacts().
    'api_token' => 'XX|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx',
    'smtp' => [
        'host'         => 'smtp.messageglobe.com',
        'port'         => 587,
        'from_address' => 'no-reply@yourapp.com',
        'from_name'    => 'YourApp',
        'username'     => 'smtp-user',
        'password'     => 'smtp-password',
        'encryption'   => 'tls',
    ],
]);

// Send an SMS
$response = $mg->sms()->send(
    (new SmsMessage())
        ->to('393612345678')
        ->from('YourName')
        ->message('This is a test message')
        ->highQuality()
);
echo $response->messageId();

// Create a contact
$contact = $mg->contacts()->create('6065ecdc9184a', (new ContactRequest())->phone('393310000000'));
echo $contact->uid();

// Send an email
$mg->email()->send(
    (new EmailMessage())
        ->to('jane@example.com', 'Jane Doe')
        ->subject('Welcome')
        ->html('<h1>Hi Jane</h1>')
        ->text('Hi Jane')
);
```

## SMS

### Configuration

Get your API token from the [developers dashboard](https://dashboard.messageglobe.com/developers).
The same `ApiConfig` is used by both the SMS and Contacts clients.

```php
use MessageGlobe\ApiConfig;
use MessageGlobe\Sms\SmsClient;

$client = new SmsClient(new ApiConfig('XX|your-api-token'));

// Optionally set the response language ("en" or "it"):
$client = new SmsClient(new ApiConfig('XX|your-api-token', ApiConfig::DEFAULT_BASE_URL, ApiConfig::LANGUAGE_IT));
```

### Sending a message

`SmsMessage` is a fluent builder. The two gateways:

- **HQ** (`->highQuality()`) — custom `sender_id` and delivery reports. `sender_id` is required.
- **LQ** (`->lowQuality()`) — no custom sender, no delivery report.

```php
use MessageGlobe\Sms\SmsMessage;

$response = $client->send(
    (new SmsMessage())
        ->to('393612345678')        // call multiple times, or pass "n1,n2" for several recipients
        ->from('YourName')          // sender_id (max 11 chars if alphanumeric)
        ->message('Hello world')
        ->highQuality()
        ->dlrCallbackUrl('https://yourapp.com/webhooks/dlr') // optional, HQ only
);

$result = $response->first();
echo $result->messageId();   // "xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
echo $result->status();      // "Sent"
echo $result->cost();        // 0.06
```

Message type (`plain` vs `unicode`) defaults to `plain`. Let the SDK pick it based on the
content — messages with non-GSM characters (emoji, Cyrillic, …) are sent as `unicode`:

```php
(new SmsMessage())
    ->to('393612345678')
    ->from('YourName')
    ->messageAutoType('Привет 😀');   // -> unicode automatically
```

### Multiple recipients

```php
$response = $client->send(
    (new SmsMessage())
        ->to('393612345678,880172145789')  // or chain ->to() calls
        ->from('YourName')
        ->message('Hello everyone')
        ->highQuality()
);

foreach ($response->all() as $result) {
    echo $result->recipient(), ' => ', $result->messageId(), PHP_EOL;
}
```

### Checking status

```php
$result = $client->status('xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx');
echo $result->status();      // e.g. "Delivered"
echo $result->updatedAt();
```

### Delivery report (DLR) callbacks

When you pass `dlrCallbackUrl()` with the HQ gateway, MessageGlobe POSTs a JSON payload to your
URL for each delivery update:

```json
{
    "message_id": "xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
    "recipient": "393612345678",
    "sender_id": "YourName",
    "status_code": 1,
    "status": "Delivered",
    "updated_at": "2024-06-28T11:41:51.000000Z"
}
```

`status_code` values: `1` Delivered, `2` Failed, `8` Sent.

## Contacts

Contacts live inside a list identified by its **group id** (the list uid). Use the same
`ApiConfig` / API token as SMS.

```php
use MessageGlobe\ApiConfig;
use MessageGlobe\Contacts\ContactsClient;
use MessageGlobe\Contacts\ContactRequest;

$client = new ContactsClient(new ApiConfig('XX|your-api-token'));
```

### Creating a contact

At least one of `phone` or `email` is required; `firstName` and `lastName` are optional.

```php
$contact = $client->create('6065ecdc9184a', (new ContactRequest())
    ->phone('393310000000')
    ->firstName('Jane')
    ->lastName('Doe'));

echo $contact->uid();       // "67fcf95f3170c"
echo $contact->status();    // "subscribe"
echo $contact->createdAt();
```

### Deleting a contact

Provide the list group id and the contact uid returned at creation.

```php
$client->delete('6065ecdc9184a', '606732aec8705');
```

A failed delete (e.g. the contact does not exist) throws an `ApiException` with
`apiErrorCode()` `1002` ("Risorsa non trovata").

## Email

```php
use MessageGlobe\Email\Attachment;
use MessageGlobe\Email\EmailClient;
use MessageGlobe\Email\EmailMessage;
use MessageGlobe\Email\SmtpConfig;

$client = new EmailClient(new SmtpConfig(
    'smtp.messageglobe.com',
    587,
    'no-reply@yourapp.com',
    'YourApp',
    'smtp-user',
    'smtp-password',
    SmtpConfig::ENCRYPTION_TLS
));

$client->send(
    (new EmailMessage())
        ->to('jane@example.com', 'Jane Doe')
        ->cc('team@example.com')
        ->replyTo('support@yourapp.com')
        ->subject('Your report')
        ->html('<h1>Report ready</h1><p>See attachment.</p>')
        ->text('Report ready. See attachment.')
        ->attach(Attachment::fromPath('/path/to/report.pdf'))
        ->attach(Attachment::fromContent($csvString, 'data.csv', 'text/csv'))
);
```

Encryption options: `SmtpConfig::ENCRYPTION_TLS` (STARTTLS), `ENCRYPTION_SSL` (SMTPS), or
`ENCRYPTION_NONE`. Omit `username`/`password` for an unauthenticated relay.

## Error handling

Every exception thrown by the SDK implements `MessageGlobe\Exception\MessageGlobeExceptionInterface`,
so you can catch them all in one place:

```php
use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\ValidationException;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;

try {
    $client->send($sms);
} catch (ValidationException $e) {
    // Client-side validation failed (bad number, missing sender_id, ...)
} catch (ApiException $e) {
    // The API returned an error
    echo $e->getMessage();       // "Invalid params"
    echo $e->apiErrorCode();     // 200
    echo $e->httpStatusCode();   // 422
    print_r($e->errors());       // ['recipient' => '... non è un numero mobile valido']
} catch (MessageGlobeExceptionInterface $e) {
    // Any other SDK error (transport, email, configuration, ...)
}
```

| Exception              | Thrown when                                            |
|------------------------|--------------------------------------------------------|
| `ConfigurationException` | Invalid or missing configuration                     |
| `ValidationException`    | A message or contact fails client-side validation    |
| `ApiException`           | A REST endpoint (SMS or Contacts) returns an error   |
| `TransportException`     | Network failure or an undecodable response           |
| `EmailException`         | SMTP delivery fails                                  |

## Custom HTTP client

The REST clients (`SmsClient`, `ContactsClient`) use a zero-dependency cURL client by default.
You can supply your own by implementing `MessageGlobe\Http\HttpClientInterface` — handy for
testing or for reusing your application's HTTP stack.

```php
$client = new SmsClient($config, new MyHttpClient());
$contacts = new ContactsClient($config, new MyHttpClient());
```

## Testing

```bash
composer install
composer test
```

## License

MIT
