<?php

declare(strict_types=1);

namespace MessageGlobe\Tests\Email;

use MessageGlobe\Email\Attachment;
use MessageGlobe\Email\EmailMessage;
use MessageGlobe\Exception\ValidationException;
use PHPUnit\Framework\TestCase;

final class EmailMessageTest extends TestCase
{
    public function testFluentBuilderStoresValues(): void
    {
        $message = (new EmailMessage())
            ->to('jane@example.com', 'Jane')
            ->cc('cc@example.com')
            ->bcc('bcc@example.com')
            ->replyTo('reply@example.com')
            ->from('sender@example.com', 'Sender')
            ->subject('Hi')
            ->html('<p>Hello</p>')
            ->text('Hello')
            ->header('X-Campaign', '42');

        self::assertSame([['email' => 'jane@example.com', 'name' => 'Jane']], $message->getTo());
        self::assertSame([['email' => 'cc@example.com', 'name' => null]], $message->getCc());
        self::assertSame([['email' => 'bcc@example.com', 'name' => null]], $message->getBcc());
        self::assertSame(['email' => 'reply@example.com', 'name' => null], $message->getReplyTo());
        self::assertSame('sender@example.com', $message->getFromAddress());
        self::assertSame('Hi', $message->getSubject());
        self::assertSame('<p>Hello</p>', $message->getHtmlBody());
        self::assertSame('Hello', $message->getTextBody());
        self::assertSame(['X-Campaign' => '42'], $message->getHeaders());
    }

    public function testInvalidRecipientThrows(): void
    {
        $this->expectException(ValidationException::class);

        (new EmailMessage())->to('not-an-email');
    }

    public function testValidateRequiresRecipient(): void
    {
        $this->expectException(ValidationException::class);

        (new EmailMessage())->subject('Hi')->text('Body')->validate();
    }

    public function testValidateRequiresBody(): void
    {
        $this->expectException(ValidationException::class);

        (new EmailMessage())->to('jane@example.com')->subject('Hi')->validate();
    }

    public function testValidPassesValidation(): void
    {
        $message = (new EmailMessage())->to('jane@example.com')->text('Body');

        $message->validate();

        self::assertCount(1, $message->getTo());
    }

    public function testAttachmentFromContent(): void
    {
        $attachment = Attachment::fromContent('data', 'report.txt', 'text/plain');
        $message = (new EmailMessage())->to('jane@example.com')->text('Body')->attach($attachment);

        self::assertCount(1, $message->getAttachments());
        self::assertFalse($message->getAttachments()[0]->isFile());
        self::assertSame('report.txt', $message->getAttachments()[0]->filename());
    }
}
