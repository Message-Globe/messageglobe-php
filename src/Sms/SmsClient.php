<?php

declare(strict_types=1);

namespace MessageGlobe\Sms;

use MessageGlobe\Exception\ApiException;
use MessageGlobe\Exception\TransportException;
use MessageGlobe\Exception\ValidationException;
use MessageGlobe\Http\CurlHttpClient;
use MessageGlobe\Http\HttpClientInterface;
use MessageGlobe\Http\HttpResponse;

/**
 * Client for the MessageGlobe SMS REST API (v3).
 *
 * @see https://dashboard.messageglobe.com/developers
 */
final class SmsClient
{
    private SmsConfig $config;

    private HttpClientInterface $httpClient;

    /**
     * @param SmsConfig                $config     API token and endpoint configuration.
     * @param HttpClientInterface|null $httpClient Custom HTTP client; defaults to {@see CurlHttpClient}.
     */
    public function __construct(SmsConfig $config, ?HttpClientInterface $httpClient = null)
    {
        $this->config = $config;
        $this->httpClient = $httpClient ?? new CurlHttpClient();
    }

    /**
     * Send an SMS to one or more recipients.
     *
     * @throws ValidationException When the message is incomplete or invalid.
     * @throws ApiException        When the API responds with an error.
     * @throws TransportException  When the request cannot be completed or decoded.
     */
    public function send(SmsMessage $message): SmsResponse
    {
        $message->validate();

        $body = $this->encodeBody($message->toArray());

        $response = $this->httpClient->request(
            'POST',
            $this->config->endpoint('sms/send'),
            $this->headers(true),
            $body
        );

        $payload = $this->guard($response);

        return SmsResponse::fromApiPayload($payload);
    }

    /**
     * Retrieve the current status of a previously sent message.
     *
     * @param string $messageId The unique message id returned when sending.
     *
     * @throws ValidationException When the message id is empty.
     * @throws ApiException        When the API responds with an error.
     * @throws TransportException  When the request cannot be completed or decoded.
     */
    public function status(string $messageId): SmsResult
    {
        if (trim($messageId) === '') {
            throw new ValidationException('A message id is required to query SMS status.');
        }

        $response = $this->httpClient->request(
            'GET',
            $this->config->endpoint('sms/status/' . rawurlencode($messageId)),
            $this->headers(false)
        );

        $payload = $this->guard($response);
        $data = (isset($payload['data']) && is_array($payload['data'])) ? $payload['data'] : [];

        return SmsResult::fromArray($data);
    }

    /**
     * @param array<string, string> $payload
     *
     * @throws TransportException When the payload cannot be JSON-encoded.
     */
    private function encodeBody(array $payload): string
    {
        try {
            return json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\JsonException $e) {
            throw new TransportException('Failed to encode request payload: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * @return array<string, string>
     */
    private function headers(bool $withContentType): array
    {
        $headers = [
            'Authorization' => 'Bearer ' . $this->config->apiToken(),
            'Accept' => 'application/json',
        ];

        if ($withContentType) {
            $headers['Content-Type'] = 'application/json';
        }

        $language = $this->config->acceptLanguage();
        if ($language !== null) {
            $headers['Accept-Language'] = $language;
        }

        return $headers;
    }

    /**
     * Decode the response and raise an {@see ApiException} on any error.
     *
     * @return array<mixed>
     *
     * @throws ApiException
     * @throws TransportException
     */
    private function guard(HttpResponse $response): array
    {
        $payload = $response->json();

        $isErrorStatus = isset($payload['status']) && $payload['status'] === 'error';

        if ($response->isSuccessful() && !$isErrorStatus) {
            return $payload;
        }

        $message = isset($payload['message']) ? (string) $payload['message'] : 'The API request failed.';
        $apiErrorCode = isset($payload['error']) ? (int) $payload['error'] : null;

        throw new ApiException(
            $message,
            $response->statusCode(),
            $apiErrorCode,
            $this->extractErrors($payload),
            $payload
        );
    }

    /**
     * Pull the field-level error map out of an error payload's `data.errors`.
     *
     * @param array<mixed> $payload
     *
     * @return array<string, string>
     */
    private function extractErrors(array $payload): array
    {
        if (!isset($payload['data']['errors']) || !is_array($payload['data']['errors'])) {
            return [];
        }

        $errors = [];
        foreach ($payload['data']['errors'] as $field => $reason) {
            $errors[(string) $field] = is_scalar($reason) ? (string) $reason : json_encode($reason);
        }

        return $errors;
    }
}
