<?php

declare(strict_types=1);

namespace MessageGlobe\Email;

use MessageGlobe\Exception\EmailException;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Sends {@see EmailMessage} instances over SMTP using PHPMailer.
 */
final class EmailClient
{
    private SmtpConfig $config;

    public function __construct(SmtpConfig $config)
    {
        $this->config = $config;
    }

    /**
     * Send an email message.
     *
     * @throws \MessageGlobe\Exception\ValidationException When the message is incomplete.
     * @throws EmailException                              When the SMTP transport fails.
     */
    public function send(EmailMessage $message): void
    {
        $message->validate();

        $mailer = $this->createMailer();

        try {
            $this->applyMessage($mailer, $message);
            $mailer->send();
        } catch (PHPMailerException $e) {
            throw new EmailException('Failed to send email: ' . $e->getMessage(), (int) $e->getCode(), $e);
        }
    }

    private function createMailer(): PHPMailer
    {
        // Passing true enables exceptions, which we translate to EmailException.
        $mailer = new PHPMailer(true);
        $mailer->isSMTP();
        $mailer->Host = $this->config->host();
        $mailer->Port = $this->config->port();
        $mailer->Timeout = $this->config->timeout();
        $mailer->CharSet = PHPMailer::CHARSET_UTF8;
        $mailer->Encoding = PHPMailer::ENCODING_BASE64;

        $username = $this->config->username();
        if ($username !== null) {
            $mailer->SMTPAuth = true;
            $mailer->Username = $username;
            $mailer->Password = (string) $this->config->password();
        }

        switch ($this->config->encryption()) {
            case SmtpConfig::ENCRYPTION_TLS:
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                break;
            case SmtpConfig::ENCRYPTION_SSL:
                $mailer->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                break;
            case SmtpConfig::ENCRYPTION_NONE:
                $mailer->SMTPSecure = '';
                $mailer->SMTPAutoTLS = false;
                break;
        }

        $mailer->setFrom($this->config->fromAddress(), $this->config->fromName() ?? '');

        return $mailer;
    }

    /**
     * @throws PHPMailerException
     */
    private function applyMessage(PHPMailer $mailer, EmailMessage $message): void
    {
        $fromAddress = $message->getFromAddress();
        if ($fromAddress !== null) {
            $mailer->setFrom($fromAddress, $message->getFromName() ?? '');
        }

        foreach ($message->getTo() as $recipient) {
            $mailer->addAddress($recipient['email'], $recipient['name'] ?? '');
        }
        foreach ($message->getCc() as $recipient) {
            $mailer->addCC($recipient['email'], $recipient['name'] ?? '');
        }
        foreach ($message->getBcc() as $recipient) {
            $mailer->addBCC($recipient['email'], $recipient['name'] ?? '');
        }

        $replyTo = $message->getReplyTo();
        if ($replyTo !== null) {
            $mailer->addReplyTo($replyTo['email'], $replyTo['name'] ?? '');
        }

        $mailer->Subject = $message->getSubject();

        $html = $message->getHtmlBody();
        $text = $message->getTextBody();

        if ($html !== null) {
            $mailer->isHTML(true);
            $mailer->Body = $html;
            if ($text !== null) {
                $mailer->AltBody = $text;
            }
        } else {
            $mailer->isHTML(false);
            $mailer->Body = (string) $text;
        }

        foreach ($message->getAttachments() as $attachment) {
            if ($attachment->isFile()) {
                $mailer->addAttachment(
                    (string) $attachment->path(),
                    $attachment->filename(),
                    PHPMailer::ENCODING_BASE64,
                    $attachment->mimeType() ?? ''
                );
            } else {
                $mailer->addStringAttachment(
                    (string) $attachment->content(),
                    $attachment->filename(),
                    PHPMailer::ENCODING_BASE64,
                    $attachment->mimeType() ?? ''
                );
            }
        }

        foreach ($message->getHeaders() as $name => $value) {
            $mailer->addCustomHeader($name, $value);
        }
    }
}
