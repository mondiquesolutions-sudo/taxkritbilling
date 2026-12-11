<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Party;
use App\Models\Payment;
use App\Models\SubscriptionPlan;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Generates Statutory GST Tax Invoices for SaaS Subscriptions (SAC Code 998313)
 * Issuer: Master Platform Business #1 (TaxKrit GST ERP SaaS)
 * Customer: Subscribed Business
 */
class SubscriptionInvoiceService
{
    /**
     * Generate or fetch existing GST Tax Invoice for a subscription payment
     */
    public function generateForPayment(Payment $payment, ?SubscriptionPlan $plan = null): Invoice
    {
        // If an invoice is already linked, return it
        if (!empty($payment->invoice_id)) {
            $existing = Invoice::find($payment->invoice_id);
            if ($existing) {
                return $existing;
            }
        }

        $business = Business::find($payment->business_id) ?? Business::first();
        $masterBiz = Business::find(1) ?? Business::first();

        // Resolve plan
        if (!$plan && !empty($payment->subscription_plan_id)) {
            $plan = SubscriptionPlan::find($payment->subscription_plan_id);
        }
        if (!$plan) {
            $plan = SubscriptionPlan::first();
        }

        $planName = $plan ? $plan->name : 'TaxKrit GST ERP Subscription';
        $totalPaid = (float) $payment->amount;
        if ($totalPaid <= 0) {
            $totalPaid = $plan ? (float) $plan->price : 999.00;
        }

        // Calculate 18% GST (Tax Inclusive or Exclusive based on rate)
        // Standard SaaS is 18% GST (SAC 998313: IT and Software Services)
        $taxRate = 18.00;
        $taxableAmount = round($totalPaid / 1.18, 2);
        $totalTax = round($totalPaid - $taxableAmount, 2);

        // Determine Inter-state vs Intra-state
        $masterState = $masterBiz->state_code ?? '07'; // Default Delhi
        $clientState = $business->state_code ?? $masterState;
        $isInterState = ($masterState !== $clientState);

        if ($isInterState) {
            $cgstAmount = 0.00;
            $sgstAmount = 0.00;
            $igstAmount = $totalTax;
            $cgstRate = 0.00;
            $sgstRate = 0.00;
            $igstRate = 18.00;
        } else {
            $halfTax = round($totalTax / 2, 2);
            $cgstAmount = $halfTax;
            $sgstAmount = $totalTax - $halfTax;
            $igstAmount = 0.00;
            $cgstRate = 9.00;
            $sgstRate = 9.00;
            $igstRate = 0.00;
        }

        return DB::transaction(function () use (
            $masterBiz, $business, $plan, $payment, $planName,
            $totalPaid, $taxableAmount, $totalTax, $isInterState,
            $cgstRate, $cgstAmount, $sgstRate, $sgstAmount, $igstRate, $igstAmount
        ) {
            // Find or create customer party for this business under Master Business
            $party = Party::firstOrCreate(
                [
                    'business_id' => $masterBiz->id,
                    'name'        => $business->business_name,
                ],
                [
                    'party_type'         => 'client',
                    'party_code'         => 'CLT-SUB-' . $business->id,
                    'email'              => $business->email ?: "biz{$business->id}@taxkritbilling.com",
                    'phone'              => $business->phone ?: '9999999999',
                    'gstin'              => $business->gstin,
                    'pan_number'         => $business->pan_number,
                    'billing_address'    => $business->address_line1 ?: 'Commercial Complex',
                    'billing_city'       => $business->city ?: 'Business District',
                    'billing_state_name' => $business->state_name ?: 'Maharashtra',
                    'billing_state_code' => $business->state_code ?: '27',
                    'billing_pincode'    => $business->pincode ?: '400001',
                    'billing_country'    => 'India',
                    'is_active'          => true,
                ]
            );

            // Generate clean document number: SUB-YYYYMM-XXXX
            $datePrefix = Carbon::now()->format('Ym');
            $docNumber = "SUB-{$datePrefix}-" . str_pad($payment->id, 5, '0', STR_PAD_LEFT);

            $invoice = Invoice::create([
                'business_id'                 => $masterBiz->id,
                'party_id'                    => $party->id,
                'document_type'               => 'sales_invoice',
                'document_number'             => $docNumber,
                'reference_number'            => $payment->transaction_id ?: ('TXN-' . $payment->id),
                'document_date'               => Carbon::now()->toDateString(),
                'due_date'                    => Carbon::now()->toDateString(),
                'billing_state_code'          => $business->state_code ?: $masterBiz->state_code,
                'place_of_supply_state_code'  => $business->state_code ?: $masterBiz->state_code,
                'place_of_supply_name'        => $business->state_name ?: 'Domestic Supply',
                'is_inter_state'              => $isInterState,
                'reverse_charge'              => false,
                'gst_supply_type'             => 'B2B',
                'billing_address'             => $party->full_address ?? ($business->address_line1 ?: 'Registered Office'),
                'shipping_address'            => $party->full_address ?? ($business->address_line1 ?: 'Registered Office'),
                'subtotal_amount'             => $taxableAmount,
                'discount_amount'             => 0.00,
                'taxable_amount'              => $taxableAmount,
                'cgst_amount'                 => $cgstAmount,
                'sgst_amount'                 => $sgstAmount,
                'igst_amount'                 => $igstAmount,
                'cess_amount'                 => 0.00,
                'total_tax_amount'            => $totalTax,
                'shipping_charges'            => 0.00,
                'round_off'                   => 0.00,
                'grand_total'                 => $totalPaid,
                'paid_amount'                 => $totalPaid,
                'balance_due'                 => 0.00,
                'payment_status'              => 'paid',
                'document_status'             => 'paid',
                'notes'                       => "TaxKrit GST ERP SaaS Subscription [{$planName}]. Payment Mode: " . strtoupper(str_replace('_', ' ', $payment->payment_mode ?? 'Offline UPI/Bank Transfer')) . ". Transaction Ref: " . ($payment->transaction_id ?? 'VERIFIED'),
                'terms_and_conditions'        => "1. This is a computer generated statutory GST Tax Invoice for IT & Software Application Services (SAC 998313).\n2. Includes full cloud ERP hosting, database backups, GST filing reconciliations, and mobile application access.\n3. Subject to TaxKrit Terms of Service.",
            ]);

            // Create Invoice Item (SAC 998313)
            InvoiceItem::create([
                'invoice_id'            => $invoice->id,
                'product_id'            => null,
                'item_name'             => "TaxKrit GST ERP SaaS License Subscription - {$planName}",
                'description'           => "Cloud ERP Platform License, Multi-Branch Billing, GST Returns Filing & AI Voice Assistant Access for {$business->business_name}",
                'hsn_sac_code'          => '998313',
                'unit_id'               => null,
                'unit_short_name'       => 'NOS',
                'conversion_to_primary' => 1.0000,
                'quantity'              => 1.000,
                'primary_unit_quantity' => 1.000,
                'unit_price'            => $taxableAmount,
                'purchase_cost_at_sale' => 0.00,
                'discount_percent'      => 0.00,
                'discount_amount'       => 0.00,
                'taxable_value'         => $taxableAmount,
                'gst_rate'              => 18.00,
                'cgst_rate'             => $cgstRate,
                'cgst_amount'           => $cgstAmount,
                'sgst_rate'             => $sgstRate,
                'sgst_amount'           => $sgstAmount,
                'igst_rate'             => $igstRate,
                'igst_amount'           => $igstAmount,
                'cess_rate'             => 0.00,
                'cess_amount'           => 0.00,
                'line_total'            => $totalPaid,
            ]);

            // Link invoice to payment
            try {
                $payment->update([
                    'invoice_id'              => $invoice->id,
                    'subscription_invoice_id' => $invoice->id,
                ]);
            } catch (\Throwable $e) {
                // If column doesn't exist, ignore
            }

            return $invoice;
        });
    }
}
