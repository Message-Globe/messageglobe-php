<?php

declare(strict_types=1);

namespace MessageGlobe\Tests\Sms;

use MessageGlobe\Exception\ValidationException;
use MessageGlobe\Sms\SmsMessage;
use PHPUnit\Framework\TestCase;

final class SmsMessageTest extends TestCase
{
    public function testBuildsPayloadForSingleRecipient(): void
    {
        $message = (new SmsMessage())
            ->to('393612345678')
            ->from('YourName')
            ->message('This is a test message')
            ->highQuality();

        self::assertSame([
            'recipient' => '393612345678',
            'sender_id' => 'YourName',
            'type' => 'plain',
            'message' => 'This is a test message',
            'gateway' => 'HQ',
        ], $message->toArray());
    }

    public function testAccumulatesMultipleRecipients(): void
    {
        $message = (new SmsMessage())
            ->to('393612345678')
            ->to('880172145789')
            ->from('YourName')
            ->message('Hello');

        self::assertSame(['393612345678', '880172145789'], $message->getRecipients());
        self::assertSame('393612345678,880172145789', $message->toArray()['recipient']);
    }

    public function testCommaSeparatedRecipientsAreSplit(): void
    {
        $message = (new SmsMessage())->to('393612345678, 880172145789');

        self::assertSame(['393612345678', '880172145789'], $message->getRecipients());
    }

    public function testLeadingPlusIsStripped(): void
    {
        $message = (new SmsMessage())->to('+393612345678');

        self::assertSame(['393612345678'], $message->getRecipients());
    }

    public function testInvalidRecipientThrows(): void
    {
        $this->expectException(ValidationException::class);

        (new SmsMessage())->to('not-a-number');
    }

    public function testIncludesCallbackUrlWhenSet(): void
    {
        $payload = (new SmsMessage())
            ->to('393612345678')
            ->from('YourName')
            ->message('Hi')
            ->dlrCallbackUrl('https://example.com/dlr')
            ->toArray();

        self::assertSame('https://example.com/dlr', $payload['dlr_callback_url']);
    }

    public function testInvalidCallbackUrlThrows(): void
    {
        $this->expectException(ValidationException::class);

        (new SmsMessage())->dlrCallbackUrl('not a url');
    }

    public function testHqGatewayRequiresSenderId(): void
    {
        $this->expectException(ValidationException::class);

        (new SmsMessage())
            ->to('393612345678')
            ->message('Hi')
            ->highQuality()
            ->validate();
    }

    public function testLqGatewayDoesNotRequireSenderId(): void
    {
        $message = (new SmsMessage())
            ->to('393612345678')
            ->message('Hi')
            ->lowQuality();

        $message->validate();

        self::assertSame('LQ', $message->getGateway());
    }

    public function testAlphanumericSenderIdLengthIsEnforced(): void
    {
        $this->expectException(ValidationException::class);

        (new SmsMessage())
            ->to('393612345678')
            ->from('ThisNameIsWayTooLong')
            ->message('Hi')
            ->validate();
    }

    public function testEmptyMessageThrows(): void
    {
        $this->expectException(ValidationException::class);

        (new SmsMessage())
            ->to('393612345678')
            ->from('YourName')
            ->validate();
    }

    public function testDetectTypeReturnsPlainForGsm(): void
    {
        self::assertSame(SmsMessage::TYPE_PLAIN, SmsMessage::detectType('Hello world! àèéù'));
    }

    public function testDetectTypeReturnsUnicodeForNonGsm(): void
    {
        self::assertSame(SmsMessage::TYPE_UNICODE, SmsMessage::detectType('Привет 😀'));
    }

    public function testMessageAutoTypeSetsUnicode(): void
    {
        $message = (new SmsMessage())
            ->to('393612345678')
            ->from('YourName')
            ->messageAutoType('emoji 🚀');

        self::assertSame(SmsMessage::TYPE_UNICODE, $message->getType());
    }
}
