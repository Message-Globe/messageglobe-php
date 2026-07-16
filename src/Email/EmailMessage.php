<?php

declare(strict_types=1);

namespace MessageGlobe\Email;

use MessageGlobe\Exception\ValidationException;

/**
 * Fluent, immutable-ish builder describing a single email message.
 *
 * Example:
 * <code>
 * $message = (new EmailMessage())
 *     ->to('user@example.com', 'Jane Doe')
 *     ->subject('Welcome')
 *     ->html('<h1>Hi Jane</h1>')
 *     ->text('Hi Jane');
 * </code>
 */
final class EmailMessage
{
    /** @var array<int, array{email: string, name: string|null}> */
    private array $to = [];

    /** @var array<int, array{email: string, name: string|null}> */
    private array $cc = [];

    /** @var array<int, array{email: string, name: string|null}> */
    private array $bcc = [];

    /** @var array{email: string, name: string|null}|null */
    private ?array $replyTo = null;

    private ?string $fromAddress = null;

    private ?string $fromName = null;

    private string $subject = '';

    private ?string $htmlBody = null;

    private ?string $textBody = null;

    /** @var array<int, Attachment> */
    private array $attachments = [];

    /** @var array<string, string> */
    private array $headers = [];

    public function to(string $email, ?string $name = null): self
    {
        $this->to[] = $this->recipient($email, $name);

        return $this;
    }

    public function cc(string $email, ?string $name = null): self
    {
        $this->cc[] = $this->recipient($email, $name);

        return $this;
    }

    public function bcc(string $email, ?string $name = null): self
    {
        $this->bcc[] = $this->recipient($email, $name);

        return $this;
    }

    public function replyTo(string $email, ?string $name = null): self
    {
        $this->replyTo = $this->recipient($email, $name);

        return $this;
    }

    /**
     * Override the default from address configured on the transport.
     */
    public function from(string $email, ?string $name = null): self
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException(sprintf('Invalid from address "%s".', $email));
        }

        $this->fromAddress = $email;
        $this->fromName = $name;

        return $this;
    }

    public function subject(string $subject): self
    {
        $this->subject = $subject;

        return $this;
    }

    /**
     * Set the HTML body. When both HTML and text are set, the text is used
     * as the plain-text alternative part.
     */
    public function html(string $html): self
    {
        $this->htmlBody = $html;

        return $this;
    }

    public function text(string $text): self
    {
        $this->textBody = $text;

        return $this;
    }

    public function attach(Attachment $attachment): self
    {
        $this->attachments[] = $attachment;

        return $this;
    }

    /**
     * Add a custom header, e.g. "X-Campaign-Id".
     */
    public function header(string $name, string $value): self
    {
        if (trim($name) === '') {
            throw new ValidationException('Custom header name must not be empty.');
        }

        $this->headers[$name] = $value;

        return $this;
    }

    /**
     * @return array<int, array{email: string, name: string|null}>
     */
    public function getTo(): array
    {
        return $this->to;
    }

    /**
     * @return array<int, array{email: string, name: string|null}>
     */
    public function getCc(): array
    {
        return $this->cc;
    }

    /**
     * @return array<int, array{email: string, name: string|null}>
     */
    public function getBcc(): array
    {
        return $this->bcc;
    }

    /**
     * @return array{email: string, name: string|null}|null
     */
    public function getReplyTo(): ?array
    {
        return $this->replyTo;
    }

    public function getFromAddress(): ?string
    {
        return $this->fromAddress;
    }

    public function getFromName(): ?string
    {
        return $this->fromName;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function getHtmlBody(): ?string
    {
        return $this->htmlBody;
    }

    public function getTextBody(): ?string
    {
        return $this->textBody;
    }

    /**
     * @return array<int, Attachment>
     */
    public function getAttachments(): array
    {
        return $this->attachments;
    }

    /**
     * @return array<string, string>
     */
    public function getHeaders(): array
    {
        return $this->headers;
    }

    /**
     * Validate that the message is complete enough to be sent.
     *
     * @throws ValidationException
     */
    public function validate(): void
    {
        if ($this->to === [] && $this->cc === [] && $this->bcc === []) {
            throw new ValidationException('An email must have at least one recipient (to, cc or bcc).');
        }

        if ($this->htmlBody === null && $this->textBody === null) {
            throw new ValidationException('An email must have an HTML or text body.');
        }
    }

    /**
     * @return array{email: string, name: string|null}
     */
    private function recipient(string $email, ?string $name): array
    {
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException(sprintf('Invalid email address "%s".', $email));
        }

        return ['email' => $email, 'name' => $name];
    }
}
