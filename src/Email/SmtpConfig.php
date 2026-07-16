<?php

declare(strict_types=1);

namespace MessageGlobe\Email;

use MessageGlobe\Exception\ConfigurationException;

/**
 * Immutable SMTP connection settings used by {@see EmailClient}.
 */
final class SmtpConfig
{
    public const ENCRYPTION_TLS = 'tls';
    public const ENCRYPTION_SSL = 'ssl';
    public const ENCRYPTION_NONE = 'none';

    private const ENCRYPTIONS = [
        self::ENCRYPTION_TLS,
        self::ENCRYPTION_SSL,
        self::ENCRYPTION_NONE,
    ];

    private string $host;

    private int $port;

    private string $fromAddress;

    private ?string $fromName;

    private ?string $username;

    private ?string $password;

    private string $encryption;

    private int $timeout;

    /**
     * @param string      $host        SMTP server hostname or IP.
     * @param int         $port        SMTP server port (1-65535).
     * @param string      $fromAddress Default envelope/from address for outgoing mail.
     * @param string|null $fromName    Default from display name.
     * @param string|null $username    SMTP auth username, or null for no authentication.
     * @param string|null $password    SMTP auth password.
     * @param string      $encryption  One of the ENCRYPTION_* constants.
     * @param int         $timeout     Connection timeout in seconds.
     *
     * @throws ConfigurationException When any value is invalid.
     */
    public function __construct(
        string $host,
        int $port,
        string $fromAddress,
        ?string $fromName = null,
        ?string $username = null,
        ?string $password = null,
        string $encryption = self::ENCRYPTION_TLS,
        int $timeout = 30
    ) {
        if (trim($host) === '') {
            throw new ConfigurationException('SMTP host must not be empty.');
        }

        if ($port < 1 || $port > 65535) {
            throw new ConfigurationException(sprintf('SMTP port must be between 1 and 65535, got %d.', $port));
        }

        if (filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false) {
            throw new ConfigurationException(sprintf('Invalid from address "%s".', $fromAddress));
        }

        if (!in_array($encryption, self::ENCRYPTIONS, true)) {
            throw new ConfigurationException(sprintf(
                'Invalid encryption "%s". Expected one of: %s.',
                $encryption,
                implode(', ', self::ENCRYPTIONS)
            ));
        }

        if ($timeout < 1) {
            throw new ConfigurationException('SMTP timeout must be a positive integer.');
        }

        $this->host = $host;
        $this->port = $port;
        $this->fromAddress = $fromAddress;
        $this->fromName = $fromName;
        $this->username = $username;
        $this->password = $password;
        $this->encryption = $encryption;
        $this->timeout = $timeout;
    }

    /**
     * Build a config using MessageGlobe's documented SMTP settings
     * (host dashboard.messageglobe.com, port 465, SSL).
     *
     * @param string      $username    Your MessageGlobe login username.
     * @param string      $apiToken    Your API token (used as the SMTP password).
     * @param string      $fromAddress Default from address for outgoing mail.
     * @param string|null $fromName    Default from display name.
     *
     * @throws ConfigurationException
     */
    public static function forMessageGlobe(
        string $username,
        string $apiToken,
        string $fromAddress,
        ?string $fromName = null
    ): self {
        return new self(
            'dashboard.messageglobe.com',
            465,
            $fromAddress,
            $fromName,
            $username,
            $apiToken,
            self::ENCRYPTION_SSL
        );
    }

    /**
     * Build a config from an associative array.
     *
     * Recognised keys: host, port, from_address, from_name, username,
     * password, encryption, timeout.
     *
     * @param array<string, mixed> $config
     *
     * @throws ConfigurationException
     */
    public static function fromArray(array $config): self
    {
        if (!isset($config['host'])) {
            throw new ConfigurationException('Missing required SMTP config key "host".');
        }
        if (!isset($config['port'])) {
            throw new ConfigurationException('Missing required SMTP config key "port".');
        }
        if (!isset($config['from_address'])) {
            throw new ConfigurationException('Missing required SMTP config key "from_address".');
        }

        return new self(
            (string) $config['host'],
            (int) $config['port'],
            (string) $config['from_address'],
            isset($config['from_name']) ? (string) $config['from_name'] : null,
            isset($config['username']) ? (string) $config['username'] : null,
            isset($config['password']) ? (string) $config['password'] : null,
            isset($config['encryption']) ? (string) $config['encryption'] : self::ENCRYPTION_TLS,
            isset($config['timeout']) ? (int) $config['timeout'] : 30
        );
    }

    public function host(): string
    {
        return $this->host;
    }

    public function port(): int
    {
        return $this->port;
    }

    public function fromAddress(): string
    {
        return $this->fromAddress;
    }

    public function fromName(): ?string
    {
        return $this->fromName;
    }

    public function username(): ?string
    {
        return $this->username;
    }

    public function password(): ?string
    {
        return $this->password;
    }

    public function encryption(): string
    {
        return $this->encryption;
    }

    public function timeout(): int
    {
        return $this->timeout;
    }
}
