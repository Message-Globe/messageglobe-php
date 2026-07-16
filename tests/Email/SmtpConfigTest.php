<?php

declare(strict_types=1);

namespace MessageGlobe\Tests\Email;

use MessageGlobe\Email\SmtpConfig;
use MessageGlobe\Exception\ConfigurationException;
use PHPUnit\Framework\TestCase;

final class SmtpConfigTest extends TestCase
{
    public function testValidConfig(): void
    {
        $config = new SmtpConfig('smtp.example.com', 587, 'no-reply@example.com', 'App');

        self::assertSame('smtp.example.com', $config->host());
        self::assertSame(587, $config->port());
        self::assertSame('no-reply@example.com', $config->fromAddress());
        self::assertSame('App', $config->fromName());
        self::assertSame(SmtpConfig::ENCRYPTION_TLS, $config->encryption());
    }

    public function testFromArray(): void
    {
        $config = SmtpConfig::fromArray([
            'host' => 'smtp.example.com',
            'port' => 465,
            'from_address' => 'no-reply@example.com',
            'encryption' => 'ssl',
        ]);

        self::assertSame(465, $config->port());
        self::assertSame(SmtpConfig::ENCRYPTION_SSL, $config->encryption());
    }

    public function testForMessageGlobePreset(): void
    {
        $config = SmtpConfig::forMessageGlobe('me@example.com', 'XX|token', 'no-reply@example.com', 'App');

        self::assertSame('dashboard.messageglobe.com', $config->host());
        self::assertSame(465, $config->port());
        self::assertSame(SmtpConfig::ENCRYPTION_SSL, $config->encryption());
        self::assertSame('me@example.com', $config->username());
        self::assertSame('XX|token', $config->password());
        self::assertSame('no-reply@example.com', $config->fromAddress());
    }

    public function testEmptyHostThrows(): void
    {
        $this->expectException(ConfigurationException::class);

        new SmtpConfig('', 587, 'no-reply@example.com');
    }

    public function testInvalidPortThrows(): void
    {
        $this->expectException(ConfigurationException::class);

        new SmtpConfig('smtp.example.com', 70000, 'no-reply@example.com');
    }

    public function testInvalidFromAddressThrows(): void
    {
        $this->expectException(ConfigurationException::class);

        new SmtpConfig('smtp.example.com', 587, 'not-an-email');
    }

    public function testInvalidEncryptionThrows(): void
    {
        $this->expectException(ConfigurationException::class);

        new SmtpConfig('smtp.example.com', 587, 'no-reply@example.com', null, null, null, 'rot13');
    }

    public function testFromArrayMissingKeyThrows(): void
    {
        $this->expectException(ConfigurationException::class);

        SmtpConfig::fromArray(['host' => 'smtp.example.com', 'port' => 587]);
    }
}
