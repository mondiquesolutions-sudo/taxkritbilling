<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\PaymentGatewayConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MultiPaymentGatewayService
{
    /**
     * Supported Indian Payment Methods
     */
    public const SUPPORTED_GATEWAYS = [
        'upi_qr'        => 'UPI ID (Scan & Pay QR / VPA)',
        'razorpay'      => 'Razorpay PG (Cards, UPI, NetBanking)',
        'payu'          => 'PayU India PG (Cards, UPI, NetBanking, Wallets)',
        'cashfree'      => 'Cashfree PG (UPI, Cards, NetBanking, Wallets)',
        'phonepe'       => 'PhonePe PG (UPI, Cards, NetBanking)',
        'bank_transfer' => 'NEFT / RTGS / IMPS Direct Bank Transfer',
    ];

    public function calculateGatewayCommission(?PaymentGatewayConfig $config, float $baseAmount): array
    {
        $extra = is_array($config?->additional_config) ? $config->additional_config : [];
        $commissionPercent = round(max(0.0, (float) ($extra['commission_percent'] ?? 0)), 2);
        $passToCustomer = (bool) ($extra['pass_fee_to_customer'] ?? ($commissionPercent > 0));
        $commissionAmount = ($passToCustomer && $commissionPercent > 0)
            ? round($baseAmount * ($commissionPercent / 100), 2)
            : 0.00;
        $payableAmount = round($baseAmount + $commissionAmount, 2);

        return [
            'base_amount'          => round($baseAmount, 2),
            'commission_percent'   => $commissionPercent,
            'commission_amount'    => $commissionAmount,
            'payable_amount'       => $payableAmount,
            'pass_fee_to_customer' => $passToCustomer,
        ];
    }

    /**
     * Initialize payment session / UPI instructions for configured method.
     */
    public function initiateGatewayPayment(Business $business, Invoice $invoice, string $gateway, float $amount): array
    {
        $config = PaymentGatewayConfig::where('business_id', $business->id)
            ->where('gateway_name', $gateway)
            ->first();

        $feeInfo = $this->calculateGatewayCommission($config, $amount);
        $payableAmount = $feeInfo['payable_amount'];
        $orderRef = 'ORD-' . strtoupper($gateway) . '-' . $invoice->id . '-' . strtoupper(Str::random(6));
        $amountPaise = (int) round($payableAmount * 100);

        $session = match ($gateway) {
            'bhim_upi', 'upi_qr' => $this->generateBhimUpiCode($business, $invoice, $orderRef, $payableAmount),
            'razorpay'           => $this->createRazorpayOrder($business, $invoice, $config, $orderRef, $amountPaise),
            'payu'               => $this->createPayuOrder($business, $invoice, $config, $orderRef, $payableAmount),
            'cashfree'           => $this->createCashfreeOrder($business, $invoice, $config, $orderRef, $payableAmount),
            'phonepe'            => $this->createPhonePeOrder($business, $invoice, $config, $orderRef, $payableAmount),
            'bank_transfer'      => $this->getBankTransferInstructions($business, $invoice, $config, $orderRef, $payableAmount),
            default              => throw new \InvalidArgumentException("Unsupported payment gateway: {$gateway}"),
        };

        return array_merge($feeInfo, $session);
    }

    /**
     * PAYU INDIA ORDER & SHA-512 HASH INITIALIZATION
     */
    protected function createPayuOrder(Business $business, Invoice $invoice, ?PaymentGatewayConfig $config, string $orderRef, float $amount): array
    {
        $merchantKey = trim((string) ($config?->key_id_or_merchant_id ?: env('PAYU_MERCHANT_KEY', 'gtKFFx')));
        $salt        = trim((string) ($config?->key_secret_or_salt ?: env('PAYU_MERCHANT_SALT', '4R38IvwiV57FwVpsgOvTXBdLE4tHUXFW')));
        $env         = $config?->environment ?? 'sandbox';
        $actionUrl   = $env === 'production' ? 'https://secure.payu.in/_payment' : 'https://test.payu.in/_payment';

        $txnId       = 'PAYU' . $invoice->id . strtoupper(Str::random(8));
        $amtStr      = number_format($amount, 2, '.', '');
        $productInfo = 'Invoice ' . $invoice->document_number;
        $firstName   = preg_replace('/[^A-Za-z0-9 ]/', '', (string) ($invoice->party?->name ?? 'Customer')) ?: 'Customer';
        $email       = $invoice->party?->email ?: ($business->email ?: 'customer@taxkritbilling.com');
        $phone       = preg_replace('/\D+/', '', (string) ($invoice->party?->phone ?? $business->phone ?? '9999999999')) ?: '9999999999';

        // Standard PayU SHA-512 Request Hash: key|txnid|amount|productinfo|firstname|email|udf1|udf2|udf3|udf4|udf5||||||SALT
        $hashString = "{$merchantKey}|{$txnId}|{$amtStr}|{$productInfo}|{$firstName}|{$email}|||||||||||{$salt}";
        $hash = strtolower(hash('sha512', $hashString));

        $callbackUrl = route('invoices.public-pay.payu-callback', ['invoice' => $invoice->id, 'token' => $invoice->getPublicPaymentToken()]);

        return [
            'gateway'          => 'payu',
            'environment'      => $env,
            'action_url'       => $actionUrl,
            'key'              => $merchantKey,
            'txnid'            => $txnId,
            'gateway_order_id' => $txnId,
            'order_ref'        => $orderRef,
            'amount'           => $amtStr,
            'productinfo'      => $productInfo,
            'firstname'        => $firstName,
            'email'            => $email,
            'phone'            => $phone,
            'surl'             => $callbackUrl,
            'furl'             => $callbackUrl,
            'hash'             => $hash,
        ];
    }

    /**
     * CASHFREE PG ORDERS API (v2023-08-01)
     */
    protected function createCashfreeOrder(Business $business, Invoice $invoice, ?PaymentGatewayConfig $config, string $orderRef, float $amount): array
    {
        $appId     = trim((string) ($config?->key_id_or_merchant_id ?: env('CASHFREE_APP_ID', '')));
        $secretKey = trim((string) ($config?->key_secret_or_salt ?: env('CASHFREE_SECRET_KEY', '')));
        $env       = ($config?->environment ?? 'sandbox') === 'production' ? 'production' : 'sandbox';
        $apiUrl    = $env === 'production' ? 'https://api.cashfree.com/pg/orders' : 'https://sandbox.cashfree.com/pg/orders';

        $cfOrderId = 'CF_' . $invoice->id . '_' . strtoupper(Str::random(8));
        $firstName = preg_replace('/[^A-Za-z0-9 ]/', '', (string) ($invoice->party?->name ?? 'Customer')) ?: 'Customer';
        $email     = $invoice->party?->email ?: ($business->email ?: 'customer@taxkritbilling.com');
        $phone     = preg_replace('/\D+/', '', (string) ($invoice->party?->phone ?? $business->phone ?? '9999999999'));
        $phone     = strlen($phone) >= 10 ? substr($phone, -10) : '9999999999';

        $returnUrl = route('invoices.public-pay.cashfree-callback', [
            'invoice' => $invoice->id,
            'token'   => $invoice->getPublicPaymentToken(),
        ]) . '&order_id={order_id}';

        $paymentSessionId = null;
        $apiError = null;

        if ($appId !== '' && $secretKey !== '') {
            try {
                $response = Http::timeout(15)->withHeaders([
                    'x-client-id'     => $appId,
                    'x-client-secret' => $secretKey,
                    'x-api-version'   => '2023-08-01',
                    'Content-Type'    => 'application/json',
                    'Accept'          => 'application/json',
                ])->post($apiUrl, [
                    'order_id'       => $cfOrderId,
                    'order_amount'   => round($amount, 2),
                    'order_currency' => 'INR',
                    'customer_details' => [
                        'customer_id'    => 'CUST_' . ($invoice->party_id ?: $invoice->id),
                        'customer_name'  => $firstName,
                        'customer_email' => $email,
                        'customer_phone' => $phone,
                    ],
                    'order_meta' => [
                        'return_url' => $returnUrl,
                    ],
                    'order_note' => 'Invoice ' . $invoice->document_number,
                ]);

                $body = $response->json();
                if ($response->successful() && !empty($body['payment_session_id'])) {
                    $paymentSessionId = $body['payment_session_id'];
                    $cfOrderId = $body['order_id'] ?? $cfOrderId;
                } else {
                    $apiError = $body['message'] ?? ('Cashfree API error (' . $response->status() . ')');
                }
            } catch (\Throwable $e) {
                $apiError = 'Cashfree connection error: ' . $e->getMessage();
            }
        } else {
            $apiError = 'Cashfree App ID & Secret Key are not configured in Indian Gateways.';
        }

        return [
            'gateway'            => 'cashfree',
            'environment'        => $env,
            'gateway_order_id'   => $cfOrderId,
            'order_ref'          => $orderRef,
            'payment_session_id' => $paymentSessionId,
            'amount'             => round($amount, 2),
            'currency'           => 'INR',
            'return_url'         => $returnUrl,
            'api_error'          => $apiError,
        ];
    }

    /**
     * PHONEPE ORDER INITIALIZATION
     */
    protected function createPhonePeOrder(Business $business, Invoice $invoice, ?PaymentGatewayConfig $config, string $orderRef, float $amount): array
    {
        $merchantId = $config?->key_id_or_merchant_id ?: env('PHONEPE_MERCHANT_ID', 'MERCHANTUAT');

        return [
            'gateway'          => 'phonepe',
            'environment'      => $config?->environment ?? 'sandbox',
            'merchant_id'      => $merchantId,
            'gateway_order_id' => 'TXN_' . Str::random(12),
            'order_ref'        => $orderRef,
            'amount'           => $amount,
            'currency'         => 'INR',
            'customer_name'    => $invoice->party?->name ?? 'Customer',
            'customer_phone'   => $invoice->party?->phone ?? $business->phone,
        ];
    }

    /**
     * 1. RAZORPAY ORDER INITIALIZATION
     */
    protected function createRazorpayOrder(Business $business, Invoice $invoice, ?PaymentGatewayConfig $config, string $orderRef, int $amountPaise): array
    {
        $keyId = $config?->key_id_or_merchant_id ?: env('RAZORPAY_KEY_ID', 'rzp_test_demoKey12345');

        return [
            'gateway'          => 'razorpay',
            'environment'      => $config?->environment ?? 'sandbox',
            'key_id'           => $keyId,
            'gateway_order_id' => 'order_' . Str::random(14),
            'order_ref'        => $orderRef,
            'amount_paise'     => $amountPaise,
            'currency'         => 'INR',
            'customer_name'    => $invoice->party?->name ?? 'Customer',
            'customer_email'   => $invoice->party?->email ?? $business->email,
            'customer_phone'   => $invoice->party?->phone ?? $business->phone,
        ];
    }

    /**
     * 2. OFFICIAL NPCI BHIM UPI QR & INTENT CODE GENERATOR
     * Format: upi://pay?pa={vpa}&pn={name}&mc={mcc}&tr={ref}&tn={note}&am={amt}&cu=INR
     */
    public function generateBhimUpiCode(Business $business, Invoice $invoice, string $orderRef, float $amount): array
    {
        $vpa = preg_replace('/\s+/', '', trim($business->upi_id ?: 'taxkrit@upi'));
        $cleanPn = trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Za-z0-9 ]/', '', $business->business_name))) ?: 'Merchant';
        $cleanTn = preg_replace('/[^A-Za-z0-9\-]/', '', $invoice->document_number);
        $formattedAmount = number_format($amount, 2, '.', '');

        // Standard NPCI UPI QR (without mc=5411 so personal & merchant VPAs both scan cleanly)
        $upiIntentUri = "upi://pay?pa={$vpa}&pn=" . rawurlencode($cleanPn) . "&am={$formattedAmount}&cu=INR&tn=" . rawurlencode($cleanTn);
        $qrCodeApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=M&margin=4&data=' . rawurlencode($upiIntentUri);

        return [
            'gateway'          => 'bhim_upi',
            'gateway_order_id' => $orderRef,
            'upi_vpa'          => $vpa,
            'payee_name'       => $business->business_name,
            'amount'           => $amount,
            'upi_intent_uri'   => $upiIntentUri,
            'qr_code_url'      => $qrCodeApiUrl,
        ];
    }

    /**
     * 3. DIRECT BANK TRANSFER (NEFT / RTGS / IMPS)
     */
    protected function getBankTransferInstructions(Business $business, Invoice $invoice, ?PaymentGatewayConfig $config, string $orderRef, float $amount): array
    {
        $accountName   = $config?->bank_account_name ?: ($business->bank_account_name ?: $business->business_name);
        $accountNumber = $config?->bank_account_number ?: ($business->bank_account_number ?: 'N/A');
        $ifscCode      = $config?->bank_ifsc_code ?: ($business->bank_ifsc_code ?: 'N/A');
        $branch        = $config?->bank_branch ?: ($business->bank_branch ?: 'Corporate Branch');
        $bankName      = $business->bank_name ?: 'Bank Transfer';

        return [
            'gateway'          => 'bank_transfer',
            'gateway_order_id' => $orderRef,
            'amount'           => $amount,
            'bank_details'     => [
                'bank_name'      => $bankName,
                'account_name'   => $accountName,
                'account_number' => $accountNumber,
                'ifsc_code'      => $ifscCode,
                'branch'         => $branch,
                'narration'      => 'INV-' . $invoice->document_number,
            ],
        ];
    }
}
