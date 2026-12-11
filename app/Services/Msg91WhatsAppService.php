<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class Msg91WhatsAppService
{
    protected string $authKey;
    protected string $integratedNumber;
    protected string $templateName;
    protected string $templateLang;
    protected string $smsOtpTemplateId;
    protected bool $hasCopyButton;

    public function __construct()
    {
        $this->authKey          = (string) env('MSG91_AUTH_KEY', '');
        $this->integratedNumber = preg_replace('/[^0-9]/', '', (string) env('MSG91_WHATSAPP_INTEGRATED_NUMBER', ''));
        $this->templateName     = (string) env('MSG91_WHATSAPP_TEMPLATE_NAME', '');
        $this->templateLang     = (string) env('MSG91_WHATSAPP_TEMPLATE_LANG', 'en');
        $this->smsOtpTemplateId = (string) env('MSG91_OTP_TEMPLATE_ID', '');
        $this->hasCopyButton    = (bool) env('MSG91_WHATSAPP_COPY_BUTTON', false);
    }

    public function isConfigured(): bool
    {
        return $this->authKey !== '';
    }

    /**
     * Send 6-digit Login OTP via MSG91 WhatsApp API (with optional MSG91 SMS OTP fallback).
     */
    public function sendLoginOtp(string $mobile, string $otp): array
    {
        $phone = preg_replace('/[^0-9]/', '', $mobile);
        if (strlen($phone) === 10) {
            $phone = '91' . $phone;
        }
        if (strlen($phone) !== 12) {
            return ['success' => false, 'message' => 'Please enter a valid 10-digit Indian mobile number.'];
        }

        if ($this->authKey === '') {
            return ['success' => false, 'message' => 'MSG91_AUTH_KEY is not configured in .env.'];
        }

        // 1. MSG91 WhatsApp Template API
        if ($this->integratedNumber !== '' && $this->templateName !== '') {
            try {
                $components = [
                    'body_1' => [
                        'type'  => 'text',
                        'value' => $otp,
                    ],
                ];
                if ($this->hasCopyButton) {
                    $components['button_1'] = [
                        'subtype' => 'url',
                        'type'    => 'text',
                        'value'   => $otp,
                    ];
                }

                $payload = [
                    'integrated_number' => $this->integratedNumber,
                    'content_type'      => 'template',
                    'payload'           => [
                        'messaging_product' => 'whatsapp',
                        'type'              => 'template',
                        'template'          => [
                            'name'              => $this->templateName,
                            'language'          => [
                                'code'   => $this->templateLang,
                                'policy' => 'deterministic',
                            ],
                            'to_and_components' => [
                                [
                                    'to'         => [$phone],
                                    'components' => $components,
                                ],
                            ],
                        ],
                    ],
                ];

                $res = Http::timeout(12)
                    ->withHeaders([
                        'authkey'      => $this->authKey,
                        'Content-Type' => 'application/json',
                        'Accept'       => 'application/json',
                    ])
                    ->post('https://api.msg91.com/api/v5/whatsapp/whatsapp-outbound-message/bulk/', $payload);

                $data = $res->json();
                if ($res->successful() && (($data['status'] ?? '') !== 'fail') && (($data['type'] ?? '') !== 'error')) {
                    return [
                        'success' => true,
                        'channel' => 'msg91_whatsapp',
                        'message' => "OTP sent via MSG91 WhatsApp to +{$phone}.",
                    ];
                }

                Log::warning('MSG91 WhatsApp OTP error: ' . $res->body());
                if ($this->smsOtpTemplateId === '') {
                    return [
                        'success' => false,
                        'message' => 'MSG91 WhatsApp error: ' . ($data['message'] ?? $res->body()),
                    ];
                }
            } catch (\Throwable $e) {
                Log::warning('MSG91 WhatsApp exception: ' . $e->getMessage());
                if ($this->smsOtpTemplateId === '') {
                    return ['success' => false, 'message' => 'MSG91 connection error: ' . $e->getMessage()];
                }
            }
        }

        // 2. Fallback: MSG91 SMS OTP API (if MSG91_OTP_TEMPLATE_ID is set)
        if ($this->smsOtpTemplateId !== '') {
            try {
                $otpRes = Http::timeout(10)
                    ->withHeaders([
                        'authkey'      => $this->authKey,
                        'Content-Type' => 'application/json',
                        'Accept'       => 'application/json',
                    ])
                    ->post('https://control.msg91.com/api/v5/otp', [
                        'template_id' => $this->smsOtpTemplateId,
                        'mobile'      => $phone,
                        'otp'         => $otp,
                    ]);

                $otpData = $otpRes->json();
                if ($otpRes->successful() && (($otpData['type'] ?? '') === 'success')) {
                    return [
                        'success' => true,
                        'channel' => 'msg91_sms',
                        'message' => "OTP sent via MSG91 to +{$phone}.",
                    ];
                }

                return [
                    'success' => false,
                    'message' => 'MSG91 OTP error: ' . ($otpData['message'] ?? $otpRes->body()),
                ];
            } catch (\Throwable $e) {
                return ['success' => false, 'message' => 'MSG91 connection error: ' . $e->getMessage()];
            }
        }

        return [
            'success' => false,
            'message' => 'Configure MSG91_WHATSAPP_INTEGRATED_NUMBER and MSG91_WHATSAPP_TEMPLATE_NAME in .env.',
        ];
    }
}
