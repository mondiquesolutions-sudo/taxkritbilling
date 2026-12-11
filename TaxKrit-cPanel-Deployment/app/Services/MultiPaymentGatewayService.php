<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\PaymentGatewayConfig;
use Illuminate\Support\Str;

class MultiPaymentGatewayService
{
    /**
     * Supported Indian Payment Methods (Cleaned: PhonePe, Paytm, Cashfree, Instamojo removed)
     */
    public const SUPPORTED_GATEWAYS = [
        'bhim_upi'      => 'BHIM UPI (NPCI Standard Compliant QR & Deep-Link)',
        'razorpay'      => 'Razorpay PG (Cards, UPI, NetBanking)',
        'bank_transfer' => 'NEFT / RTGS / IMPS Direct Bank Transfer',
    ];

    /**
     * Initialize payment session / UPI instructions for configured method.
     */
    public function initiateGatewayPayment(Business $business, Invoice $invoice, string $gateway, float $amount): array
    {
        $config = PaymentGatewayConfig::where('business_id', $business->id)
            ->where('gateway_name', $gateway)
            ->first();

        $orderRef = 'ORD-' . strtoupper($gateway) . '-' . $invoice->id . '-' . strtoupper(Str::random(6));
        $amountPaise = (int) round($amount * 100);

        return match ($gateway) {
            'bhim_upi', 'upi_qr' => $this->generateBhimUpiCode($business, $invoice, $orderRef, $amount),
            'razorpay'           => $this->createRazorpayOrder($business, $invoice, $config, $orderRef, $amountPaise),
            'bank_transfer'      => $this->getBankTransferInstructions($business, $invoice, $config, $orderRef, $amount),
            default              => throw new \InvalidArgumentException("Unsupported payment gateway: {$gateway}"),
        };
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
        $vpa = trim($business->upi_id ?: 'taxkrit@upi');
        $payeeName = urlencode(trim($business->business_name));
        $note = urlencode('TaxKrit ' . $invoice->document_number);
        $formattedAmount = number_format($amount, 2, '.', '');
        $txnId = 'TXN' . date('Ymd') . $invoice->id . rand(100, 999);

        // Standard NPCI BHIM UPI specifications
        $upiIntentUri = "upi://pay?pa={$vpa}&pn={$payeeName}&mc=5411&tid={$txnId}&tr={$orderRef}&tn={$note}&am={$formattedAmount}&cu=INR";
        $qrCodeApiUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' . urlencode($upiIntentUri);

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
