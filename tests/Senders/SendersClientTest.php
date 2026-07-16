<?php

declare(strict_types=1);

namespace MessageGlobe\Tests\Senders;

use MessageGlobe\ApiConfig;
use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\ValidationException;
use MessageGlobe\Http\HttpResponse;
use MessageGlobe\Senders\SenderIdRequest;
use MessageGlobe\Senders\SendersClient;
use MessageGlobe\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class SendersClientTest extends TestCase
{
    private const LIST_SUCCESS = <<<'JSON'
{
    "status": "success",
    "message": null,
    "data": [
        {"id": 1, "uid": "sender_uid_example_1", "sender_id": "TuoSenderID", "status": "active"},
        {"id": 2, "uid": "sender_uid_example_2", "sender_id": "AltroSender", "status": "pending"}
    ]
}
JSON;

    private const SHOW_SUCCESS = <<<'JSON'
{
    "status": "success",
    "message": null,
    "data": {"id": 1, "uid": "sender_uid_example_2", "sender_id": "TuoSenderID", "status": "active", "price": "0"}
}
JSON;

    private const NOT_FOUND = <<<'JSON'
{"status": "error", "error": 0, "message": "locale.exceptions.not_found", "data": 404}
JSON;

    private const CREATE_SUCCESS = <<<'JSON'
{
    "status": "success",
    "message": "Sender ID creato con successo. In attesa di approvazione",
    "data": {"sender_id": "TuoSenderID", "uid": "sender_uid_example_3", "status": "pending", "id": 3}
}
JSON;

    private function validRequest(): SenderIdRequest
    {
        return (new SenderIdRequest())
            ->senderId('TuoSender')
            ->company('La Tua Azienda')
            ->taxCode('ABCDEF12G34H567I')
            ->vatCode('01234567890')
            ->address('Via Roma 1')
            ->city('Roma')
            ->province('RM')
            ->country('IT')
            ->emailAddress('you@example.com')
            ->phone('391234567890')
            ->pecAddress('you@pec.example.com');
    }

    public function testAllParsesList(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::LIST_SUCCESS));
        $client = new SendersClient(new ApiConfig('XX|token'), $http);

        $senders = $client->all();

        self::assertSame('GET', $http->method);
        self::assertSame('https://dashboard.messageglobe.com/api/v3/sms-sender', $http->url);
        self::assertCount(2, $senders);
        self::assertSame('TuoSenderID', $senders[0]->senderId());
        self::assertSame('pending', $senders[1]->status());
    }

    public function testShowParsesSender(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::SHOW_SUCCESS));
        $client = new SendersClient(new ApiConfig('XX|token'), $http);

        $sender = $client->show('TuoSenderID');

        self::assertSame('GET', $http->method);
        self::assertSame('https://dashboard.messageglobe.com/api/v3/sms-sender/TuoSenderID', $http->url);
        self::assertSame(1, $sender->id());
        self::assertSame('0', $sender->price());
    }

    public function testShowNotFoundThrows(): void
    {
        $http = new FakeHttpClient(new HttpResponse(404, self::NOT_FOUND));
        $client = new SendersClient(new ApiConfig('XX|token'), $http);

        try {
            $client->show('Missing');
            self::fail('Expected ApiException.');
        } catch (ApiException $e) {
            self::assertSame('locale.exceptions.not_found', $e->getMessage());
            self::assertSame(0, $e->apiErrorCode());
            self::assertSame(404, $e->httpStatusCode());
        }
    }

    public function testCreateSendsAllFields(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::CREATE_SUCCESS));
        $client = new SendersClient(new ApiConfig('XX|token'), $http);

        $sender = $client->create($this->validRequest());

        self::assertSame('POST', $http->method);
        $body = json_decode((string) $http->requestBody, true);
        self::assertSame('TuoSender', $body['sender_id']);
        self::assertSame('01234567890', $body['vat_code']);
        self::assertSame('you@pec.example.com', $body['pec_address']);
        self::assertSame('sender_uid_example_3', $sender->uid());
        self::assertSame('pending', $sender->status());
    }

    public function testCreateMissingFieldThrows(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::CREATE_SUCCESS));
        $client = new SendersClient(new ApiConfig('XX|token'), $http);

        $this->expectException(ValidationException::class);

        $client->create((new SenderIdRequest())->senderId('ABC'));
    }

    public function testCreateSenderIdTooShortThrows(): void
    {
        $this->expectException(ValidationException::class);

        $request = $this->validRequest()->senderId('AB');
        $request->validate();
    }

    public function testDeleteSendsRequest(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, '{"status":"success","message":"deleted","data":null}'));
        $client = new SendersClient(new ApiConfig('XX|token'), $http);

        $client->delete('TuoSenderID');

        self::assertSame('DELETE', $http->method);
        self::assertSame('https://dashboard.messageglobe.com/api/v3/sms-sender/TuoSenderID', $http->url);
    }

    public function testDeleteEmptyNameThrows(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, '{"status":"success","data":null}'));
        $client = new SendersClient(new ApiConfig('XX|token'), $http);

        $this->expectException(ValidationException::class);

        $client->delete('');
    }
}
