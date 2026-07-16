<?php

declare(strict_types=1);

namespace MessageGlobe;

use MessageGlobe\Contacts\ContactsClient;
use MessageGlobe\Contacts\GroupsClient;
use MessageGlobe\Email\EmailClient;
use MessageGlobe\Email\SmtpConfig;
use MessageGlobe\Exception\ConfigurationException;
use MessageGlobe\Senders\SendersClient;
use MessageGlobe\Sms\SmsClient;

/**
 * Entry point that ties together the REST features (SMS, Contacts) and the
 * SMTP email transport.
 *
 * Construct it directly with pre-built clients, or use {@see create()} to build
 * everything from a plain configuration array. A single `api_token` authorises
 * every REST feature:
 *
 * <code>
 * $mg = MessageGlobe::create([
 *     'api_token' => 'XX|xxxxxxxx',       // enables sms() and contacts()
 *     'accept_language' => 'it',          // optional
 *     'smtp' => [                          // enables email()
 *         'host' => 'smtp.example.com', 'port' => 587,
 *         'from_address' => 'no-reply@example.com',
 *         'username' => 'user', 'password' => 'secret',
 *     ],
 * ]);
 *
 * $mg->sms()->send($sms);
 * $mg->contacts()->create($groupId, $contact);
 * $mg->groups()->create('My list');
 * $mg->senders()->all();
 * $mg->email()->send($email);
 * </code>
 */
final class MessageGlobe
{
    private ?SmsClient $sms;

    private ?ContactsClient $contacts;

    private ?GroupsClient $groups;

    private ?SendersClient $senders;

    private ?EmailClient $email;

    public function __construct(
        ?SmsClient $sms = null,
        ?ContactsClient $contacts = null,
        ?GroupsClient $groups = null,
        ?SendersClient $senders = null,
        ?EmailClient $email = null
    ) {
        $this->sms = $sms;
        $this->contacts = $contacts;
        $this->groups = $groups;
        $this->senders = $senders;
        $this->email = $email;
    }

    /**
     * Build the facade from a configuration array. Provide `api_token` (for the
     * REST features), the `smtp` key (for email), or both.
     *
     * @param array<string, mixed> $config
     *
     * @throws ConfigurationException
     */
    public static function create(array $config): self
    {
        $sms = null;
        $contacts = null;
        $groups = null;
        $senders = null;
        $email = null;

        if (isset($config['api_token'])) {
            $apiConfig = ApiConfig::fromArray($config);
            $sms = new SmsClient($apiConfig);
            $contacts = new ContactsClient($apiConfig);
            $groups = new GroupsClient($apiConfig);
            $senders = new SendersClient($apiConfig);
        }

        if (isset($config['smtp'])) {
            if (!is_array($config['smtp'])) {
                throw new ConfigurationException('The "smtp" configuration must be an array.');
            }
            $email = new EmailClient(SmtpConfig::fromArray($config['smtp']));
        }

        if ($sms === null && $email === null) {
            throw new ConfigurationException('Provide an "api_token", an "smtp" configuration, or both.');
        }

        return new self($sms, $contacts, $groups, $senders, $email);
    }

    /**
     * @throws ConfigurationException When no API token was configured.
     */
    public function sms(): SmsClient
    {
        if ($this->sms === null) {
            throw new ConfigurationException('SMS support is not configured (missing api_token).');
        }

        return $this->sms;
    }

    /**
     * @throws ConfigurationException When no API token was configured.
     */
    public function contacts(): ContactsClient
    {
        if ($this->contacts === null) {
            throw new ConfigurationException('Contacts support is not configured (missing api_token).');
        }

        return $this->contacts;
    }

    /**
     * @throws ConfigurationException When no API token was configured.
     */
    public function groups(): GroupsClient
    {
        if ($this->groups === null) {
            throw new ConfigurationException('Groups support is not configured (missing api_token).');
        }

        return $this->groups;
    }

    /**
     * @throws ConfigurationException When no API token was configured.
     */
    public function senders(): SendersClient
    {
        if ($this->senders === null) {
            throw new ConfigurationException('Sender ID support is not configured (missing api_token).');
        }

        return $this->senders;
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

    public function hasContacts(): bool
    {
        return $this->contacts !== null;
    }

    public function hasGroups(): bool
    {
        return $this->groups !== null;
    }

    public function hasSenders(): bool
    {
        return $this->senders !== null;
    }

    public function hasEmail(): bool
    {
        return $this->email !== null;
    }
}
