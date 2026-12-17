<?php

namespace App\Core\Mail;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

/**
 * SMTP Mail Driver using PHPMailer
 */
class SmtpMailDriver implements MailDriverInterface
{
    protected string $host;
    protected int $port;
    protected string $username;
    protected string $password;
    protected string $encryption;
    protected bool $auth;

    public function __construct()
    {
        $this->host = $_ENV['SMTP_HOST'] ?? $_ENV['MAIL_HOST'] ?? 'localhost';
        $this->port = (int)($_ENV['SMTP_PORT'] ?? $_ENV['MAIL_PORT'] ?? 587);
        $this->username = $_ENV['SMTP_USERNAME'] ?? $_ENV['MAIL_USERNAME'] ?? '';
        $this->password = $_ENV['SMTP_PASSWORD'] ?? $_ENV['MAIL_PASSWORD'] ?? '';
        $this->encryption = $_ENV['SMTP_ENCRYPTION'] ?? $_ENV['MAIL_ENCRYPTION'] ?? 'tls';
        $this->auth = !empty($this->username) && !empty($this->password);
    }

    public function send(MailMessage $message): bool
    {
        $mail = new PHPMailer(true);
        
        try {
            // Server settings
            $mail->isSMTP();
            $mail->Host       = $this->host;
            $mail->SMTPAuth   = $this->auth;
            $mail->Username   = $this->username;
            $mail->Password   = $this->password;
            $mail->CharSet    = 'UTF-8';
            
            if ($this->encryption === 'ssl' || $this->port === 465) {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } else {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            }
            
            $mail->Port = $this->port;

            // Sender
            $from = $message->getFrom();
            if (!empty($from)) {
                $mail->setFrom($from['email'], $from['name'] ?? '');
            }
            
            if (!empty($message->getReplyTo())) {
                $mail->addReplyTo($message->getReplyTo());
            }

            // Recipients
            foreach ($message->getTo() as $to) {
                $mail->addAddress($to['email'], $to['name'] ?? '');
            }
            foreach ($message->getCc() as $cc) {
                $mail->addCC($cc['email'], $cc['name'] ?? '');
            }
            foreach ($message->getBcc() as $bcc) {
                $mail->addBCC($bcc['email'], $bcc['name'] ?? '');
            }

            // Attachments
            foreach ($message->getAttachments() as $attachment) {
                $mail->addAttachment($attachment['path'], $attachment['name'] ?? '');
            }

            // Content
            $mail->isHTML(!empty($message->getHtml()));
            $mail->Subject = $message->getSubject();
            
            if (!empty($message->getHtml())) {
                $mail->Body = $message->getHtml();
                $mail->AltBody = $message->getText() ?: strip_tags($message->getHtml());
            } else {
                $mail->Body = $message->getText();
            }

            // Custom Headers
            foreach ($message->getHeaders() as $name => $value) {
                $mail->addCustomHeader($name, $value);
            }

            $mail->send();
            return true;
        } catch (Exception $e) {
            return false;
        }
    }
}

