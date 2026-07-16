<?php

declare(strict_types=1);

namespace MessageGlobe\Email;

use MessageGlobe\Exception\ValidationException;

/**
 * Immutable representation of an email attachment.
 *
 * An attachment is created either from a file on disk ({@see fromPath})
 * or from an in-memory string ({@see fromContent}).
 */
final class Attachment
{
    private string $filename;

    private ?string $path;

    private ?string $content;

    private ?string $mimeType;

    private function __construct(string $filename, ?string $path, ?string $content, ?string $mimeType)
    {
        $this->filename = $filename;
        $this->path = $path;
        $this->content = $content;
        $this->mimeType = $mimeType;
    }

    /**
     * Create an attachment from a readable file path.
     *
     * @param string      $path     Absolute or relative path to the file.
     * @param string|null $filename Name shown to the recipient; defaults to the file's basename.
     * @param string|null $mimeType Optional MIME type; auto-detected by PHPMailer when null.
     *
     * @throws ValidationException When the file is missing or unreadable.
     */
    public static function fromPath(string $path, ?string $filename = null, ?string $mimeType = null): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new ValidationException(sprintf('Attachment file "%s" does not exist or is not readable.', $path));
        }

        return new self($filename ?? basename($path), $path, null, $mimeType);
    }

    /**
     * Create an attachment from raw in-memory content.
     *
     * @param string      $content  Raw file contents.
     * @param string      $filename Name shown to the recipient.
     * @param string|null $mimeType Optional MIME type.
     *
     * @throws ValidationException When the filename is empty.
     */
    public static function fromContent(string $content, string $filename, ?string $mimeType = null): self
    {
        if (trim($filename) === '') {
            throw new ValidationException('Attachment filename must not be empty.');
        }

        return new self($filename, null, $content, $mimeType);
    }

    public function filename(): string
    {
        return $this->filename;
    }

    public function path(): ?string
    {
        return $this->path;
    }

    public function content(): ?string
    {
        return $this->content;
    }

    public function mimeType(): ?string
    {
        return $this->mimeType;
    }

    /**
     * True when this attachment references a file on disk rather than in-memory content.
     */
    public function isFile(): bool
    {
        return $this->path !== null;
    }
}
