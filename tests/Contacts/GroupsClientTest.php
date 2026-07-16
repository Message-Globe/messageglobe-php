<?php

declare(strict_types=1);

namespace MessageGlobe\Tests\Contacts;

use MessageGlobe\ApiConfig;
use MessageGlobe\Contacts\GroupsClient;
use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\ValidationException;
use MessageGlobe\Http\HttpResponse;
use MessageGlobe\Tests\Support\FakeHttpClient;
use PHPUnit\Framework\TestCase;

final class GroupsClientTest extends TestCase
{
    private const GROUP_SUCCESS = <<<'JSON'
{
    "status": "success",
    "data": {"uid": "list_uid_example", "name": "Codeglen", "created_at": "2025-01-01T12:02:39.000000Z"}
}
JSON;

    private const ERROR = <<<'JSON'
{"status": "error", "message": "Descrizione leggibile dell'errore."}
JSON;

    public function testCreateSendsName(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::GROUP_SUCCESS));
        $client = new GroupsClient(new ApiConfig('26|token'), $http);

        $group = $client->create('Codeglen');

        self::assertSame('POST', $http->method);
        self::assertSame('https://dashboard.messageglobe.com/api/v3/contacts', $http->url);
        self::assertSame(['name' => 'Codeglen'], json_decode((string) $http->requestBody, true));
        self::assertSame('list_uid_example', $group->uid());
        self::assertSame('Codeglen', $group->name());
    }

    public function testCreateEmptyNameThrows(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::GROUP_SUCCESS));
        $client = new GroupsClient(new ApiConfig('26|token'), $http);

        $this->expectException(ValidationException::class);

        $client->create('   ');
    }

    public function testShowUsesPost(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::GROUP_SUCCESS));
        $client = new GroupsClient(new ApiConfig('26|token'), $http);

        $client->show('list_uid_example');

        self::assertSame('POST', $http->method);
        self::assertSame('https://dashboard.messageglobe.com/api/v3/contacts/list_uid_example/show', $http->url);
        self::assertSame('{}', $http->requestBody);
    }

    public function testUpdateUsesPatch(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, self::GROUP_SUCCESS));
        $client = new GroupsClient(new ApiConfig('26|token'), $http);

        $client->update('list_uid_example', 'Codeglen Update');

        self::assertSame('PATCH', $http->method);
        self::assertSame('https://dashboard.messageglobe.com/api/v3/contacts/list_uid_example', $http->url);
        self::assertSame(['name' => 'Codeglen Update'], json_decode((string) $http->requestBody, true));
    }

    public function testDeleteUsesDelete(): void
    {
        $http = new FakeHttpClient(new HttpResponse(200, '{"status":"success","data":null}'));
        $client = new GroupsClient(new ApiConfig('26|token'), $http);

        $client->delete('list_uid_example');

        self::assertSame('DELETE', $http->method);
        self::assertSame('https://dashboard.messageglobe.com/api/v3/contacts/list_uid_example', $http->url);
    }

    public function testAllReturnsRawData(): void
    {
        $body = '{"status":"success","data":{"current_page":1,"data":[{"uid":"a"}]}}';
        $http = new FakeHttpClient(new HttpResponse(200, $body));
        $client = new GroupsClient(new ApiConfig('26|token'), $http);

        $data = $client->all();

        self::assertSame('GET', $http->method);
        self::assertSame(1, $data['current_page']);
    }

    public function testErrorWithoutErrorCodeThrows(): void
    {
        $http = new FakeHttpClient(new HttpResponse(422, self::ERROR));
        $client = new GroupsClient(new ApiConfig('26|token'), $http);

        try {
            $client->create('X');
            self::fail('Expected ApiException.');
        } catch (ApiException $e) {
            self::assertSame("Descrizione leggibile dell'errore.", $e->getMessage());
            self::assertNull($e->apiErrorCode());
            self::assertSame([], $e->errors());
        }
    }
}
