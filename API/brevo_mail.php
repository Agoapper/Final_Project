<?php
// API/Brevo_mail.php

class BrevoMailer
{
    private string $apiKey;
    private string $senderEmail;
    private string $senderName;
    private string $endpoint = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(string $apiKey, string $senderEmail, string $senderName = 'Internship Platform')
    {
        $this->apiKey = $apiKey;
        $this->senderEmail = $senderEmail;
        $this->senderName = $senderName;
    }

    /**
     * @return array{ok: bool, error: ?string}
     */
    public function send(string $toEmail, string $toName, string $subject, string $textContent, ?string $replyToEmail = null): array
    {
        if ($this->apiKey === '' || $this->senderEmail === '') {
            return [
                'ok'    => false,
                'error' => 'Brevo configuration is incomplete in API/mail_config.php.'
            ];
        }

        $payload = [
            'sender' => [
                'name'  => $this->senderName,
                'email' => $this->senderEmail,
            ],
            'to' => [
                [
                    'email' => $toEmail,
                    'name'  => $toName,
                ],
            ],
            'subject'     => $subject,
            'textContent' => $textContent,
        ];

        if ($replyToEmail && filter_var($replyToEmail, FILTER_VALIDATE_EMAIL)) {
            $payload['replyTo'] = ['email' => $replyToEmail];
        }

        $ch = curl_init($this->endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'accept: application/json',
                'api-key: ' . $this->apiKey,
                'content-type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

        $rawResponse = curl_exec($ch);
        $curlError   = curl_error($ch);
        $httpCode    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($rawResponse === false) {
            return [
                'ok'    => false,
                'error' => 'cURL error: ' . $curlError,
            ];
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            $decoded = json_decode($rawResponse, true);
            $apiMsg  = $decoded['message'] ?? ('HTTP ' . $httpCode);
            return [
                'ok'    => false,
                'error' => 'Brevo API error: ' . $apiMsg,
            ];
        }

        return [
            'ok'    => true,
            'error' => null,
        ];
    }
}