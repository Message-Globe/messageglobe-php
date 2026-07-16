<?php

declare(strict_types=1);

namespace MessageGlobe\Tests\Sms;

use MessageGlobe\Exception\ApiException;
use MessageGlobe\Http\HttpResponse;
use MessageGlobe\Sms\SmsClient;
use MessageGlobe\Sms\SmsConfig;
use MessageGlobe\Sms\SmsMessage;
use MessageGlobe\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class SmsClientTest extends TestCase
{
    private const SUCCESS_BODY = <<<'JSON'
{
    "status": "success",
    "message": "The message was scheduled correctly",
    "data": {
        "message_id": "11111111-2222-3333-4444-555555555555",
        "gateway": "HQ",
        "sender_id": "YourName",
        "recipient": "393612345678",
        "country": "IT",
        "message": "This is a test message",
        "sms_count": 1,
        "sms_type": "plain",
        "status": "Sent",
        "cost": 0.06,
        "created_at": "2024-06-28T11:41:51.000000Z"
    }
}
JSON;

    private const ERROR_BODY = <<<'JSON'
{
    "status": "error",
    "error": 200,
    "message": "Invalid params",
    "data": {
        "errors": {
            "recipient": "393612345678 non è un numero mobile valido"
        }
    }
}
JSON;

    public function testSendBuildsCorrectRequestAndParsesResponse(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::SUCCESS_BODY));
        $client = new SmsClient(new SmsConfig('XX|token', SmsConfig::DEFAULT_BASE_URL, SmsConfig::LANGUAGE_EN), $http);

        $response = $client->send(
            (new SmsMessage())
                ->to('393612345678')
                ->from('YourName')
                ->message('This is a test message')
                ->highQuality()
        );

        // Request assertions.
        self::assertSame('POST', $http->method);
        self::assertSame('https://dashboard.messageglobe.com/api/v3/sms/send', $http->url);
        self::assertSame('Bearer XX|token', $http->requestHeaders['Authorization']);
        self::assertSame('application/json', $http->requestHeaders['Accept']);
        self::assertSame('application/json', $http->requestHeaders['Content-Type']);
        self::assertSame('en', $http->requestHeaders['Accept-Language']);

        $decoded = json_decode((string) $http->requestBody, true);
        self::assertSame('393612345678', $decoded['recipient']);
        self::assertSame('YourName', $decoded['sender_id']);
        self::assertSame('HQ', $decoded['gateway']);

        // Response assertions.
        self::assertSame('11111111-2222-3333-4444-555555555555', $response->messageId());
        self::assertSame(1, $response->count());
        self::assertSame(0.06, $response->first()->cost());
        self::assertSame('Sent', $response->first()->status());
        self::assertSame('IT', $response->first()->country());
    }

    public function testErrorResponseThrowsApiException(): void
    {
        $http = new FakeHttpClient(new HttpResponse(422, self::ERROR_BODY));
        $client = new SmsClient(new SmsConfig('XX|token'), $http);

        try {
            $client->send(
                (new SmsMessage())->to('393612345678')->from('YourName')->message('Hi')
            );
            self::fail('Expected ApiException was not thrown.');
        } catch (ApiException $e) {
            self::assertSame('Invalid params', $e->getMessage());
            self::assertSame(200, $e->apiErrorCode());
            self::assertSame(422, $e->httpStatusCode());
            self::assertArrayHasKey('recipient', $e->errors());
        }
    }

    public function testErrorStatusWithHttp200StillThrows(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::ERROR_BODY));
        $client = new SmsClient(new SmsConfig('XX|token'), $http);

        $this->expectException(ApiException::class);

        $client->send((new SmsMessage())->to('393612345678')->from('YourName')->message('Hi'));
    }

    public function testStatusBuildsGetRequest(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::SUCCESS_BODY));
        $client = new SmsClient(new SmsConfig('XX|token'), $http);

        $result = $client->status('11111111-2222-3333-4444-555555555555');

        self::assertSame('GET', $http->method);
        self::assertSame(
            'https://dashboard.messageglobe.com/api/v3/sms/status/11111111-2222-3333-4444-555555555555',
            $http->url
        );
        self::assertArrayNotHasKey('Content-Type', $http->requestHeaders);
        self::assertSame('11111111-2222-3333-4444-555555555555', $result->messageId());
    }
}
