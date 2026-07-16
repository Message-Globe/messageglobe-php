<div align="center">

# MessageGlobe PHP SDK

**Un SDK PHP leggero e indipendente dal framework per [MessageGlobe](https://messageglobe.com)** —
invia SMS, gestisci contatti, liste e sender ID, e invia email tramite SMTP.

[English](README.md) · **Italiano**

[![CI](https://github.com/Message-Globe/messageglobe-php/actions/workflows/ci.yml/badge.svg)](https://github.com/Message-Globe/messageglobe-php/actions/workflows/ci.yml)

</div>

---

L'SDK non ha dipendenze da framework o CMS e si integra facilmente in Laravel, Symfony, WordPress
o PHP puro. Un unico token API (copiato dalla
[dashboard sviluppatori](https://dashboard.messageglobe.com/developers)) autorizza tutte le
funzionalità REST — SMS, Contatti, Liste e Sender ID. L'email si configura separatamente tramite SMTP.

## Indice

- [Funzionalità](#funzionalità)
- [Requisiti](#requisiti)
- [Installazione](#installazione)
- [Guida rapida](#guida-rapida)
- [SMS](#sms)
- [Contatti](#contatti)
- [Liste (gruppi)](#liste-gruppi)
- [Sender ID](#sender-id)
- [Email](#email)
- [Gestione degli errori](#gestione-degli-errori)
- [Client HTTP personalizzato](#client-http-personalizzato)
- [Test](#test)
- [Licenza](#licenza)

## Funzionalità

| Funzionalità | Trasporto | Operazioni |
|---|---|---|
| **SMS** | REST API v3 | invio, stato di consegna |
| **Contatti** | REST API v3 | crea, elimina |
| **Liste (gruppi)** | REST API v3 | crea, mostra, aggiorna, elimina, elenca |
| **Sender ID** | REST API v3 | elenca, mostra, crea, elimina |
| **Email** | SMTP | invio (HTML + testo, allegati) |

## Requisiti

- PHP **7.4+**
- `ext-curl` e `ext-json` (per le funzionalità REST)
- [`phpmailer/phpmailer`](https://github.com/PHPMailer/PHPMailer) (incluso automaticamente, per le email)

## Installazione

```bash
composer require messageglobe/sdk
```

> **Non ancora pubblicato su Packagist?** Nel frattempo, installa direttamente da GitHub
> aggiungendo il repository al tuo `composer.json`, poi richiedendo una release taggata (o `dev-main`):
>
> ```json
> {
>   "repositories": [
>     { "type": "vcs", "url": "https://github.com/Message-Globe/messageglobe-php" }
>   ]
> }
> ```
>
> ```bash
> composer require messageglobe/sdk:^1.0
> ```

## Guida rapida

Usa la facade unificata, oppure ogni client singolarmente.

```php
use MessageGlobe\MessageGlobe;
use MessageGlobe\Sms\SmsMessage;
use MessageGlobe\Contacts\ContactRequest;
use MessageGlobe\Email\EmailMessage;

$mg = MessageGlobe::create([
    // Copia il tuo token da https://dashboard.messageglobe.com/developers.
    // Questo unico token abilita tutte le funzionalità REST (SMS, Contatti, Liste, Sender ID).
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

// Invia un SMS
$response = $mg->sms()->send(
    (new SmsMessage())
        ->to('393612345678')
        ->from('YourName')
        ->message('Questo è un messaggio di prova')
        ->highQuality()
);
echo $response->messageId();

// Crea un contatto
$contact = $mg->contacts()->create('list_uid_example', (new ContactRequest())->phone('393310000000'));
echo $contact->uid();

// Invia un'email
$mg->email()->send(
    (new EmailMessage())
        ->to('jane@example.com', 'Jane Doe')
        ->subject('Benvenuta')
        ->html('<h1>Ciao Jane</h1>')
        ->text('Ciao Jane')
);
```

## SMS

### Configurazione

Ottieni il tuo token API dalla [dashboard sviluppatori](https://dashboard.messageglobe.com/developers).
Lo stesso `ApiConfig` è condiviso da tutti i client REST.

```php
use MessageGlobe\ApiConfig;
use MessageGlobe\Sms\SmsClient;

$client = new SmsClient(new ApiConfig('XX|your-api-token'));

// Imposta opzionalmente la lingua delle risposte ("en" o "it"):
$client = new SmsClient(new ApiConfig('XX|your-api-token', ApiConfig::DEFAULT_BASE_URL, ApiConfig::LANGUAGE_IT));
```

### Invio di un messaggio

`SmsMessage` è un builder fluente. Esistono due gateway:

- **HQ** (`->highQuality()`) — `sender_id` personalizzato e rapporti di consegna. Il `sender_id` è obbligatorio.
- **LQ** (`->lowQuality()`) — nessun mittente personalizzato, nessun rapporto di consegna.

```php
use MessageGlobe\Sms\SmsMessage;

$response = $client->send(
    (new SmsMessage())
        ->to('393612345678')        // chiamalo più volte, oppure passa "n1,n2" per più destinatari
        ->from('YourName')          // sender_id (max 11 caratteri se alfanumerico)
        ->message('Ciao mondo')
        ->highQuality()
        ->dlrCallbackUrl('https://yourapp.com/webhooks/dlr') // opzionale, solo HQ
);

$result = $response->first();
echo $result->messageId();   // "xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"
echo $result->status();      // "Sent"
echo $result->cost();        // 0.06
```

Il tipo di messaggio (`plain` o `unicode`) è `plain` per impostazione predefinita. Lascia che
l'SDK lo scelga dal contenuto — i messaggi con caratteri non-GSM (emoji, cirillico, …) vengono
inviati come `unicode`:

```php
(new SmsMessage())
    ->to('393612345678')
    ->from('YourName')
    ->messageAutoType('Привет 😀');   // -> unicode automaticamente
```

### Destinatari multipli

```php
$response = $client->send(
    (new SmsMessage())
        ->to('393612345678,880172145789')  // oppure concatena più chiamate ->to()
        ->from('YourName')
        ->message('Ciao a tutti')
        ->highQuality()
);

foreach ($response->all() as $result) {
    echo $result->recipient(), ' => ', $result->messageId(), PHP_EOL;
}
```

### Verifica dello stato

```php
$result = $client->status('xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx');
echo $result->status();      // es. "Delivered"
echo $result->updatedAt();
```

### Callback dei rapporti di consegna (DLR)

Quando passi `dlrCallbackUrl()` con il gateway HQ, MessageGlobe invia via POST un payload JSON
al tuo URL per ogni aggiornamento di consegna:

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

Valori di `status_code`: `1` Consegnato, `2` Fallito, `8` Inviato.

## Contatti

I contatti risiedono in una lista identificata dal suo **group id** (l'uid della lista). Usa lo
stesso `ApiConfig` / token API di SMS.

```php
use MessageGlobe\ApiConfig;
use MessageGlobe\Contacts\ContactsClient;
use MessageGlobe\Contacts\ContactRequest;

$client = new ContactsClient(new ApiConfig('XX|your-api-token'));
```

### Creare un contatto

È richiesto almeno uno tra `phone` o `email`; `firstName` e `lastName` sono facoltativi.

```php
$contact = $client->create('list_uid_example', (new ContactRequest())
    ->phone('393310000000')
    ->firstName('Jane')
    ->lastName('Doe'));

echo $contact->uid();       // "contact_uid_example"
echo $contact->status();    // "subscribe"
echo $contact->createdAt();
```

### Eliminare un contatto

Fornisci il group id della lista e l'uid del contatto restituito alla creazione.

```php
$client->delete('list_uid_example', 'contact_uid_example');
```

Un'eliminazione fallita (es. il contatto non esiste) lancia un `ApiException` con
`apiErrorCode()` `1002` ("Risorsa non trovata").

## Liste (gruppi)

Una lista — o *gruppo* — è il contenitore a cui appartengono i contatti. Il suo uid è il
`group_id` usato dal client Contatti.

```php
use MessageGlobe\ApiConfig;
use MessageGlobe\Contacts\GroupsClient;

$client = new GroupsClient(new ApiConfig('XX|your-api-token'));

$group = $client->create('Iscritti alla newsletter');
$uid   = $group->uid();

$group = $client->show($uid);
$group = $client->update($uid, 'Iscritti VIP');

$client->delete($uid);

// Elenca tutti i gruppi (dati API grezzi e paginati)
$page = $client->all();
```

`Group` espone `uid()`, `name()`, `createdAt()`, `updatedAt()` e `raw()` per il payload completo.
`all()` restituisce i dati `data` grezzi decodificati (inclusi i metadati di paginazione) perché
l'API non documenta una struttura fissa.

## Sender ID

Gestisci i sender ID (mittenti personalizzati usati con il gateway HQ) del tuo account.

```php
use MessageGlobe\ApiConfig;
use MessageGlobe\Senders\SendersClient;
use MessageGlobe\Senders\SenderIdRequest;

$client = new SendersClient(new ApiConfig('XX|your-api-token'));

// Elenca tutti i sender ID
foreach ($client->all() as $sender) {
    echo $sender->senderId(), ' => ', $sender->status(), PHP_EOL; // "active" / "pending"
}

// Cerca per nome
$sender = $client->show('YourName');

// Creane uno nuovo (inviato per approvazione — tutti i campi sono obbligatori, 3-11 caratteri)
$sender = $client->create((new SenderIdRequest())
    ->senderId('YourName')
    ->company('La Tua Azienda')
    ->taxCode('ABCDEF12G34H567I')
    ->vatCode('01234567890')
    ->address('Via Roma 1')
    ->city('Roma')
    ->province('RM')
    ->country('IT')
    ->emailAddress('you@example.com')
    ->phone('391234567890')
    ->pecAddress('you@pec.example.com'));

// Elimina per nome
$client->delete('YourName');
```

Una ricerca o eliminazione di un sender ID inesistente lancia un `ApiException` (HTTP 404,
messaggio `locale.exceptions.not_found`).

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
        ->subject('Il tuo report')
        ->html('<h1>Report pronto</h1><p>Vedi allegato.</p>')
        ->text('Report pronto. Vedi allegato.')
        ->attach(Attachment::fromPath('/path/to/report.pdf'))
        ->attach(Attachment::fromContent($csvString, 'data.csv', 'text/csv'))
);
```

Opzioni di crittografia: `SmtpConfig::ENCRYPTION_TLS` (STARTTLS), `ENCRYPTION_SSL` (SMTPS) o
`ENCRYPTION_NONE`. Ometti `username`/`password` per un relay non autenticato.

### Usare il server SMTP di MessageGlobe

MessageGlobe fornisce SMTP su `dashboard.messageglobe.com:465` (SSL). Il tuo **username** è il
tuo login MessageGlobe e la tua **password** è il tuo token API. Esiste un preset dedicato:

```php
$config = SmtpConfig::forMessageGlobe(
    'you@yourlogin.com',   // username di login MessageGlobe
    'XX|your-api-token',   // token API, usato come password SMTP
    'no-reply@yourapp.com',
    'YourApp'
);

$client = new EmailClient($config);
```

## Gestione degli errori

Ogni eccezione lanciata dall'SDK implementa `MessageGlobe\Exception\MessageGlobeExceptionInterface`,
quindi puoi catturarle tutte in un unico punto:

```php
use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\ValidationException;
use MessageGlobe\Exception\MessageGlobeExceptionInterface;

try {
    $client->send($sms);
} catch (ValidationException $e) {
    // Validazione lato client fallita (numero errato, sender_id mancante, ...)
} catch (ApiException $e) {
    // L'API ha restituito un errore
    echo $e->getMessage();       // "Invalid params"
    echo $e->apiErrorCode();     // 200
    echo $e->httpStatusCode();   // 422
    print_r($e->errors());       // ['recipient' => '... non è un numero mobile valido']
} catch (MessageGlobeExceptionInterface $e) {
    // Qualsiasi altro errore dell'SDK (trasporto, email, configurazione, ...)
}
```

| Eccezione | Lanciata quando |
|---|---|
| `ConfigurationException` | Configurazione non valida o mancante |
| `ValidationException` | Un messaggio o contatto non supera la validazione lato client |
| `ApiException` | Un endpoint REST (SMS, Contatti, Liste, Sender ID) restituisce un errore |
| `TransportException` | Errore di rete o risposta non decodificabile |
| `EmailException` | La consegna SMTP fallisce |

## Client HTTP personalizzato

Ogni client REST (`SmsClient`, `ContactsClient`, `GroupsClient`, `SendersClient`) usa per
impostazione predefinita un client cURL senza dipendenze. Puoi fornire il tuo implementando
`MessageGlobe\Http\HttpClientInterface` — utile per i test o per riutilizzare lo stack HTTP
della tua applicazione.

```php
$client = new SmsClient($config, new MyHttpClient());
$groups = new GroupsClient($config, new MyHttpClient());
```

## Test

```bash
composer install
composer test
```

## Licenza

Rilasciato sotto la [Licenza MIT](LICENSE).
