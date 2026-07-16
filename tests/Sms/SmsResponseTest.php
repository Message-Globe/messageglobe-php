<?php

declare(strict_types=1);

namespace MessageGlobe\Tests\Sms;

use MessageGlobe\Sms\SmsResponse;
use PHPUnit\Framework\TestCase;

final class SmsResponseTest extends TestCase
{
    public function testParsesSingleObjectData(): void
    {
        $response = SmsResponse::fromApiPayload([
            'status' => 'success',
            'message' => 'ok',
            'data' => ['message_id' => 'abc', 'recipient' => '393612345678'],
        ]);

        self::assertSame(1, $response->count());
        self::assertSame('abc', $response->messageId());
        self::assertSame('ok', $response->message());
    }

    public function testParsesListData(): void
    {
        $response = SmsResponse::fromApiPayload([
            'status' => 'success',
            'message' => 'ok',
            'data' => [
                ['message_id' => 'a', 'recipient' => '111111111'],
                ['message_id' => 'b', 'recipient' => '222222222'],
            ],
        ]);

        self::assertSame(2, $response->count());
        self::assertSame('a', $response->all()[0]->messageId());
        self::assertSame('b', $response->all()[1]->messageId());
    }

    public function testEmptyDataYieldsNoResults(): void
    {
        $response = SmsResponse::fromApiPayload(['status' => 'success', 'message' => 'ok', 'data' => []]);

        self::assertTrue($response->isEmpty());
        self::assertNull($response->messageId());
    }
}
