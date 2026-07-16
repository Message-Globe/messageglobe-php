<?php

declare(strict_types=1);

namespace MessageGlobe\Tests\Contacts;

use MessageGlobe\ApiConfig;
use MessageGlobe\Contacts\ContactRequest;
use MessageGlobe\Contacts\ContactsClient;
use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\ValidationException;
use MessageGlobe\Http\HttpResponse;
use MessageGlobe\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class ContactsClientTest extends TestCase
{
    private const CREATE_SUCCESS = <<<'JSON'
{
    "status": "success",
    "message": "Contatto aggiunto con successo",
    "data": {
        "uid": "67fcf95f3170c",
        "phone": 393310000000,
        "created_at": "2025-01-01T12:02:39.000000Z",
        "status": "subscribe"
    }
}
JSON;

    private const CREATE_ERROR = <<<'JSON'
{
    "status": "error",
    "error": 1001,
    "message": "Errore di validazione dei dati",
    "data": {
        "errors": {
            "phone": ["Cellulare non valido"]
        }
    }
}
JSON;

    private const DELETE_SUCCESS = <<<'JSON'
{
    "status": "success",
    "message": "Contatto eliminato con successo",
    "data": null
}
JSON;

    private const DELETE_NOT_FOUND = <<<'JSON'
{
    "status": "error",
    "error": 1002,
    "message": "Risorsa non trovata",
    "data": null
}
JSON;

    public function testCreateBuildsRequestAndParsesContact(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::CREATE_SUCCESS));
        $client = new ContactsClient(new ApiConfig('26|token'), $http);

        $contact = $client->create('6065ecdc9184a', (new ContactRequest())->phone('393310000000'));

        self::assertSame('POST', $http->method);
        self::assertSame('https://dashboard.messageglobe.com/api/v3/contacts/6065ecdc9184a/store', $http->url);
        self::assertSame('Bearer 26|token', $http->requestHeaders['Authorization']);
        self::assertSame(['phone' => '393310000000'], json_decode((string) $http->requestBody, true));

        self::assertSame('67fcf95f3170c', $contact->uid());
        self::assertSame('393310000000', $contact->phone());
        self::assertSame('subscribe', $contact->status());
    }

    public function testCreateSendsOptionalFields(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::CREATE_SUCCESS));
        $client = new ContactsClient(new ApiConfig('26|token'), $http);

        $client->create('grp', (new ContactRequest())
            ->email('jane@example.com')
            ->firstName('Jane')
            ->lastName('Doe'));

        self::assertSame([
            'email' => 'jane@example.com',
            'first_name' => 'Jane',
            'last_name' => 'Doe',
        ], json_decode((string) $http->requestBody, true));
    }

    public function testCreateWithoutPhoneOrEmailThrows(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::CREATE_SUCCESS));
        $client = new ContactsClient(new ApiConfig('26|token'), $http);

        $this->expectException(ValidationException::class);

        $client->create('grp', new ContactRequest());
    }

    public function testCreateErrorThrowsApiExceptionWithFlattenedErrors(): void
    {
        $http = new FakeHttpClient(new HttpResponse(422, self::CREATE_ERROR));
        $client = new ContactsClient(new ApiConfig('26|token'), $http);

        try {
            $client->create('grp', (new ContactRequest())->phone('393310000000'));
            self::fail('Expected ApiException was not thrown.');
        } catch (ApiException $e) {
            self::assertSame(1001, $e->apiErrorCode());
            self::assertSame('Cellulare non valido', $e->errors()['phone']);
        }
    }

    public function testDeleteBuildsRequest(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::DELETE_SUCCESS));
        $client = new ContactsClient(new ApiConfig('26|token'), $http);

        $client->delete('6065ecdc9184a', '606732aec8705');

        self::assertSame('DELETE', $http->method);
        self::assertSame(
            'https://dashboard.messageglobe.com/api/v3/contacts/6065ecdc9184a/delete/606732aec8705',
            $http->url
        );
    }

    public function testDeleteNotFoundThrowsApiException(): void
    {
        $http = new FakeHttpClient(new HttpResponse(404, self::DELETE_NOT_FOUND));
        $client = new ContactsClient(new ApiConfig('26|token'), $http);

        $this->expectException(ApiException::class);

        $client->delete('grp', 'missing');
    }

    public function testDeleteRequiresIdentifiers(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::DELETE_SUCCESS));
        $client = new ContactsClient(new ApiConfig('26|token'), $http);

        $this->expectException(ValidationException::class);

        $client->delete('grp', '');
    }
}
