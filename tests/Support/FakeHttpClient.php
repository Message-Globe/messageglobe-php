<?php

declare(strict_types=1);

namespace MessageGlobe\Tests\Support;

use MessageGlobe\Http\HttpClientInterface;
use MessageGlobe\Http\HttpResponse;

/**
 * Test double that records the last request and returns a canned response.
 */
final class FakeHttpClient implements HttpClientInterface
{
    private HttpResponse $response;

    public ?string $method = null;

    public ?string $url = null;

    /** @var array<string, string> */
    public array $requestHeaders = [];

    public ?string $requestBody = null;

    public function __construct(HttpResponse $response)
    {
        $this->response = $response;
    }

    public function request(string $method, string $url, array $headers = [], ?string $body = null): HttpResponse
    {
        $this->method = $method;
        $this->url = $url;
        $this->requestHeaders = $headers;
        $this->requestBody = $body;

        return $this->response;
    }
}
