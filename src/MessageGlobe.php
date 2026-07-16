<?php

declare(strict_types=1);

namespace MessageGlobe;

use MessageGlobe\Email\EmailClient;
use MessageGlobe\Email\SmtpConfig;
use MessageGlobe\Exception\ConfigurationException;
use MessageGlobe\Sms\SmsClient;
use MessageGlobe\Sms\SmsConfig;

/**
 * Entry point that ties together the SMS and email transports.
 *
 * Construct it directly with pre-built clients, or use {@see create()} to
 * build everything from a plain configuration array:
 *
 * <code>
 * $mg = MessageGlobe::create([
 *     'sms'  => ['api_token' => 'XX|xxxxxxxx'],
 *     'smtp' => [
 *         'host' => 'smtp.example.com', 'port' => 587,
 *         'from_address' => 'no-reply@example.com',
 *         'username' => 'user', 'password' => 'secret',
 *     ],
 * ]);
 *
 * $mg->sms()->send($sms);
 * $mg->email()->send($email);
 * </code>
 */
final class MessageGlobe
{
    private ?SmsClient $sms;

    private ?EmailClient $email;

    public function __construct(?SmsClient $sms = null, ?EmailClient $email = null)
    {
        $this->sms = $sms;
        $this->email = $email;
    }

    /**
     * Build the facade from a configuration array. Provide the "sms" key,
     * the "smtp" key, or both.
     *
     * @param array<string, mixed> $config
     *
     * @throws ConfigurationException
     */
    public static function create(array $config): self
    {
        $sms = null;
        $email = null;

        if (isset($config['sms'])) {
            if (!is_array($config['sms'])) {
                throw new ConfigurationException('The "sms" configuration must be an array.');
            }
            $sms = new SmsClient(SmsConfig::fromArray($config['sms']));
        }

        if (isset($config['smtp'])) {
            if (!is_array($config['smtp'])) {
                throw new ConfigurationException('The "smtp" configuration must be an array.');
            }
            $email = new EmailClient(SmtpConfig::fromArray($config['smtp']));
        }

        if ($sms === null && $email === null) {
            throw new ConfigurationException('Provide at least one of "sms" or "smtp" configuration.');
        }

        return new self($sms, $email);
    }

    /**
     * @throws ConfigurationException When SMS support was not configured.
     */
    public function sms(): SmsClient
    {
        if ($this->sms === null) {
            throw new ConfigurationException('SMS support is not configured.');
        }

        return $this->sms;
    }

    /**
     * @throws ConfigurationException When email support was not configured.
     */
    public function email(): EmailClient
    {
        if ($this->email === null) {
            throw new ConfigurationException('Email support is not configured.');
        }

        return $this->email;
    }

    public function hasSms(): bool
    {
        return $this->sms !== null;
    }

    public function hasEmail(): bool
    {
        return $this->email !== null;
    }
}
