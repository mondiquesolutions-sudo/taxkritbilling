<?php

namespace App\Services;

use App\Models\Business;
use App\Models\BusinessBankAccount;
use App\Models\BusinessService;
use App\Models\AmcContract;
use App\Models\ServiceVisit;
use App\Models\CrmLead;
use App\Models\CrmActivity;
use App\Models\CaClient;
use App\Models\CaDocument;
use App\Models\CaCmaReport;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\License;
use App\Models\Party;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductGroup;
use App\Models\SubscriptionPlan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DemoDataResetService
{
    public const RESET_INTERVAL_MINUTES = 30;
    public const DEMO_BUSINESS_EMAIL = 'demo@taxkritbilling.com';
    public const DEMO_CA_EMAIL = 'demo.ca@taxkritbilling.com';

    protected static function getTimestampFilePath(): string
    {
        return storage_path('app/demo_last_reset.json');
    }

    /**
     * Check if 30 minutes have elapsed and trigger auto-reset if needed.
     */
    public static function checkAndAutoReset(): bool
    {
        if (self::shouldReset()) {
            self::resetDemoData();
            return true;
        }
        return false;
    }

    /**
     * Determine if demo data is overdue for a reset.
     */
    public static function shouldReset(): bool
    {
        $filePath = self::getTimestampFilePath();
        if (!file_exists($filePath)) {
            return true;
        }

        $data = json_decode(@file_get_contents($filePath), true);
        if (empty($data['last_reset_at'])) {
            return true;
        }

        $lastReset = strtotime($data['last_reset_at']);
        $diffSeconds = time() - $lastReset;

        return $diffSeconds >= (self::RESET_INTERVAL_MINUTES * 60);
    }

    /**
     * Get real-time status of demo timer.
     */
    public static function getResetStatus(): array
    {
        $filePath = self::getTimestampFilePath();
        $lastReset = time();

        if (file_exists($filePath)) {
            $data = json_decode(@file_get_contents($filePath), true);
            if (!empty($data['last_reset_at'])) {
                $lastReset = strtotime($data['last_reset_at']);
            }
        }

        $elapsedSeconds = time() - $lastReset;
        $totalInterval = self::RESET_INTERVAL_MINUTES * 60;
        $remainingSeconds = max(0, $totalInterval - $elapsedSeconds);

        return [
            'last_reset_at'     => date('Y-m-d H:i:s', $lastReset),
            'next_reset_at'     => date('Y-m-d H:i:s', $lastReset + $totalInterval),
            'elapsed_seconds'   => $elapsedSeconds,
            'remaining_seconds' => $remainingSeconds,
            'remaining_minutes' => ceil($remainingSeconds / 60),
            'interval_minutes'  => self::RESET_INTERVAL_MINUTES,
            'is_overdue'        => $remainingSeconds <= 0,
        ];
    }

    /**
     * Perform complete, safe reset of the Demo Business context.
     * Guarantees other businesses and SuperAdmin are 100% untouched.
     */
    public static function resetDemoData(): array
    {
        try {
            // 1. Find or create the Demo Business
        $business = Business::firstOrCreate(
            ['email' => self::DEMO_BUSINESS_EMAIL],
            [
                'business_name' => 'TaxKrit Demo Technologies Pvt Ltd',
                'trade_name'    => 'TaxKrit Demo Enterprise',
                'phone'         => '+91 9820000001',
                'state_code'    => '27',
                'state_name'    => 'Maharashtra',
                'city'          => 'Mumbai',
                'pincode'       => '400001',
                'address_line1' => 'Suite 404, Tech Park, Andheri East, Mumbai',
                'gstin'         => '27AABCT1332L1Z1',
                'pan'           => 'AABCT1332L',
                'currency'      => 'INR',
                'financial_year_start' => date('Y') . '-04-01',
            ]
        );

        // Ensure business details are refreshed
        $business->update([
            'business_name' => 'TaxKrit Demo Technologies Pvt Ltd',
            'trade_name'    => 'TaxKrit Demo Enterprise',
            'phone'         => '+91 9820000001',
            'state_code'    => '27',
            'state_name'    => 'Maharashtra',
            'city'          => 'Mumbai',
            'pincode'       => '400001',
            'address_line1' => 'Suite 404, Tech Park, Andheri East, Mumbai',
            'gstin'         => '27AABCT1332L1Z1',
            'pan'           => 'AABCT1332L',
        ]);

        $bizId = $business->id;

        // 2. Ensure Users exist (Business Admin & CA Auditor)
        $bizUser = User::updateOrCreate(
            ['email' => self::DEMO_BUSINESS_EMAIL],
            [
                'name'        => 'Demo Business Owner',
                'phone'       => '+91 9820000001',
                'password'    => Hash::make('demo123'),
                'role'        => 'business_admin',
                'business_id' => $bizId,
                'is_active'   => true,
            ]
        );

        $caUser = User::updateOrCreate(
            ['email' => self::DEMO_CA_EMAIL],
            [
                'name'        => 'K. R. Mehta & Associates (CA Demo)',
                'phone'       => '+91 9820000002',
                'password'    => Hash::make('demo123'),
                'role'        => 'ca_auditor',
                'business_id' => $bizId,
                'is_active'   => true,
            ]
        );

        // 3. Ensure Active Enterprise Software License
        $plan = SubscriptionPlan::where('code', 'ENTERPRISE_ERP')->first()
            ?: SubscriptionPlan::first();

        if ($plan) {
            License::updateOrCreate(
                ['business_id' => $bizId],
                [
                    'subscription_plan_id' => $plan->id,
                    'license_key'          => 'TAXKRIT-DEMO-LIVE-LIC-2026',
                    'status'               => 'active',
                    'starts_at'            => now()->subDays(10),
                    'expires_at'           => now()->addYears(5),
                    'max_android_devices'  => 25,
                ]
            );
        }

        // 4. Clean out old Demo transactions & records strictly within demo business context
        try {
            if (Schema::hasTable('invoice_items')) {
                $invoiceIds = Invoice::where('business_id', $bizId)->pluck('id');
                InvoiceItem::whereIn('invoice_id', $invoiceIds)->delete();
            }
            if (Schema::hasTable('payments')) {
                Payment::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('invoices')) {
                Invoice::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('service_visits')) {
                ServiceVisit::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('amc_contracts')) {
                AmcContract::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('business_services')) {
                BusinessService::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('crm_activities')) {
                CrmActivity::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('crm_leads')) {
                CrmLead::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('products')) {
                Product::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('parties')) {
                Party::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('business_bank_accounts')) {
                BusinessBankAccount::where('business_id', $bizId)->delete();
            }
            if (Schema::hasTable('ca_documents')) {
                CaDocument::where('ca_user_id', $caUser->id)->delete();
            }
            if (Schema::hasTable('ca_cma_reports')) {
                CaCmaReport::where('ca_user_id', $caUser->id)->delete();
            }
            if (Schema::hasTable('ca_clients')) {
                CaClient::where('ca_user_id', $caUser->id)->delete();
            }
        } catch (\Throwable $e) {
            // Ignore if any individual table is not yet present
        }

        // 5. Seed Clean Bank Accounts
        BusinessBankAccount::create([
            'business_id'    => $bizId,
            'bank_name'      => 'HDFC Bank Ltd',
            'account_holder' => 'TaxKrit Demo Technologies Pvt Ltd',
            'account_number' => '50200088992211',
            'ifsc_code'      => 'HDFC0000123',
            'branch'         => 'Andheri East, Mumbai',
            'upi_id'         => 'taxkritdemo@okhdfcbank',
            'is_default'     => true,
            'is_active'      => true,
        ]);

        BusinessBankAccount::create([
            'business_id'    => $bizId,
            'bank_name'      => 'State Bank of India',
            'account_holder' => 'TaxKrit Demo Technologies Pvt Ltd',
            'account_number' => '301122334455',
            'ifsc_code'      => 'SBIN0000456',
            'branch'         => 'Nariman Point, Mumbai',
            'upi_id'         => 'taxkritdemo@sbi',
            'is_default'     => false,
            'is_active'      => true,
        ]);

        // 6. Seed Clean Parties (Customers & Suppliers)
        $party1 = Party::create([
            'business_id'   => $bizId,
            'name'          => 'Reliance Digital Retail Ltd',
            'company_name'  => 'Reliance Digital Retail Ltd',
            'party_type'    => 'customer',
            'gst_type'      => 'registered',
            'gstin'         => '27AAACR7148Q1ZV',
            'pan'           => 'AAACR7148Q',
            'email'         => 'billing@relianceretail.demo',
            'phone'         => '+91 9820123456',
            'state_code'    => '27',
            'state_name'    => 'Maharashtra',
            'city'          => 'Mumbai',
            'pincode'       => '400001',
            'address'       => 'Maker Chambers IV, Nariman Point, Mumbai',
            'credit_limit'  => 500000.00,
            'opening_balance' => 0.00,
        ]);

        $party2 = Party::create([
            'business_id'   => $bizId,
            'name'          => 'Tata Advanced Systems Ltd',
            'company_name'  => 'Tata Advanced Systems Ltd',
            'party_type'    => 'customer',
            'gst_type'      => 'registered',
            'gstin'         => '27AAACT2727Q1ZW',
            'pan'           => 'AAACT2727Q',
            'email'         => 'procurement@tataadvanced.demo',
            'phone'         => '+91 9820987654',
            'state_code'    => '27',
            'state_name'    => 'Maharashtra',
            'city'          => 'Pune',
            'pincode'       => '411001',
            'address'       => 'Tata Park, Hinjewadi Phase 1, Pune',
            'credit_limit'  => 1000000.00,
            'opening_balance' => 0.00,
        ]);

        $party3 = Party::create([
            'business_id'   => $bizId,
            'name'          => 'Sharma Electronics & Wholesale',
            'company_name'  => 'Sharma Electronics & Wholesale',
            'party_type'    => 'customer',
            'gst_type'      => 'unregistered',
            'email'         => 'sharma.traders@demo.in',
            'phone'         => '+91 9425112233',
            'state_code'    => '27',
            'state_name'    => 'Maharashtra',
            'city'          => 'Thane',
            'address'       => 'Shop 12, Station Road, Thane West',
            'opening_balance' => 12500.00,
        ]);

        $party4 = Party::create([
            'business_id'   => $bizId,
            'name'          => 'MicroChip Semiconductors India Ltd',
            'company_name'  => 'MicroChip Semiconductors India Ltd',
            'party_type'    => 'vendor',
            'gst_type'      => 'registered',
            'gstin'         => '24AABCM8821L1ZM',
            'pan'           => 'AABCM8821L',
            'email'         => 'sales@microchip.demo',
            'phone'         => '+91 7926543210',
            'state_code'    => '24',
            'state_name'    => 'Gujarat',
            'city'          => 'Ahmedabad',
            'address'       => 'Electronic Zone, Gandhinagar Highway, Ahmedabad',
            'opening_balance' => 0.00,
        ]);

        // 7. Seed Clean Products & Inventory
        $unitPcs = Unit::firstOrCreate(['name' => 'Pieces', 'short_name' => 'PCS']);
        $unitNos = Unit::firstOrCreate(['name' => 'Numbers', 'short_name' => 'NOS']);
        $grpIT = ProductGroup::firstOrCreate(['name' => 'IT Hardware & Systems']);
        $grpSrv = ProductGroup::firstOrCreate(['name' => 'Professional Services']);

        $prod1 = Product::create([
            'business_id'        => $bizId,
            'name'               => 'Dell OptiPlex Core i7 Workstation',
            'sku'                => 'DELL-OPT-7090',
            'hsn_code'           => '8471',
            'product_group_id'   => $grpIT->id,
            'unit_id'            => $unitNos->id,
            'purchase_price'     => 52000.00,
            'selling_price'      => 64500.00,
            'tax_rate'           => 18.00,
            'current_stock'      => 24,
            'min_stock_level'    => 5,
            'is_service'         => false,
            'is_active'          => true,
        ]);

        $prod2 = Product::create([
            'business_id'        => $bizId,
            'name'               => 'HP LaserJet Pro MFP Wireless Printer',
            'sku'                => 'HP-M428FDW',
            'hsn_code'           => '8443',
            'product_group_id'   => $grpIT->id,
            'unit_id'            => $unitNos->id,
            'purchase_price'     => 19500.00,
            'selling_price'      => 24800.00,
            'tax_rate'           => 18.00,
            'current_stock'      => 12,
            'min_stock_level'    => 3,
            'is_service'         => false,
            'is_active'          => true,
        ]);

        $prod3 = Product::create([
            'business_id'        => $bizId,
            'name'               => 'Cat6 High-Speed Network Cable Bundle (305m)',
            'sku'                => 'CAT6-305M-DRUM',
            'hsn_code'           => '8544',
            'product_group_id'   => $grpIT->id,
            'unit_id'            => $unitPcs->id,
            'purchase_price'     => 3400.00,
            'selling_price'      => 4600.00,
            'tax_rate'           => 18.00,
            'current_stock'      => 45,
            'min_stock_level'    => 10,
            'is_service'         => false,
            'is_active'          => true,
        ]);

        $prod4 = Product::create([
            'business_id'        => $bizId,
            'name'               => 'Enterprise Cloud ERP Implementation & Setup',
            'sku'                => 'SRV-ERP-SETUP',
            'hsn_code'           => '9983',
            'product_group_id'   => $grpSrv->id,
            'unit_id'            => $unitNos->id,
            'purchase_price'     => 0.00,
            'selling_price'      => 35000.00,
            'tax_rate'           => 18.00,
            'current_stock'      => 999,
            'is_service'         => true,
            'is_active'          => true,
        ]);

        // 8. Seed Clean Invoices (Tax Invoices)
        $inv1 = Invoice::create([
            'business_id'    => $bizId,
            'party_id'       => $party1->id,
            'invoice_number' => 'INV-2026-001',
            'document_type'  => 'tax_invoice',
            'invoice_date'   => now()->subDays(5)->format('Y-m-d'),
            'due_date'       => now()->addDays(25)->format('Y-m-d'),
            'subtotal'       => 129000.00,
            'taxable_amount' => 129000.00,
            'cgst_amount'    => 11610.00,
            'sgst_amount'    => 11610.00,
            'igst_amount'    => 0.00,
            'total_tax'      => 23220.00,
            'total_amount'   => 152220.00,
            'paid_amount'    => 152220.00,
            'balance_due'    => 0.00,
            'payment_status' => 'paid',
            'notes'          => 'Delivered with 1-Year On-Site Manufacturer Warranty.',
        ]);

        InvoiceItem::create([
            'invoice_id'     => $inv1->id,
            'product_id'     => $prod1->id,
            'product_name'   => $prod1->name,
            'hsn_code'       => '8471',
            'quantity'       => 2,
            'unit_price'     => 64500.00,
            'tax_rate'       => 18.00,
            'cgst_rate'      => 9.00,
            'sgst_rate'      => 9.00,
            'igst_rate'      => 0.00,
            'cgst_amount'    => 11610.00,
            'sgst_amount'    => 11610.00,
            'igst_amount'    => 0.00,
            'total_amount'   => 152220.00,
        ]);

        Payment::create([
            'business_id'    => $bizId,
            'party_id'       => $party1->id,
            'invoice_id'     => $inv1->id,
            'payment_number' => 'REC-2026-001',
            'payment_date'   => now()->subDays(3)->format('Y-m-d'),
            'amount'         => 152220.00,
            'payment_mode'   => 'bank_transfer',
            'reference_no'   => 'HDFC-RTGS-998822',
            'notes'          => 'Full payment received against INV-2026-001',
        ]);

        $inv2 = Invoice::create([
            'business_id'    => $bizId,
            'party_id'       => $party2->id,
            'invoice_number' => 'INV-2026-002',
            'document_type'  => 'tax_invoice',
            'invoice_date'   => now()->subDays(2)->format('Y-m-d'),
            'due_date'       => now()->addDays(28)->format('Y-m-d'),
            'subtotal'       => 59800.00,
            'taxable_amount' => 59800.00,
            'cgst_amount'    => 5382.00,
            'sgst_amount'    => 5382.00,
            'igst_amount'    => 0.00,
            'total_tax'      => 10764.00,
            'total_amount'   => 70564.00,
            'paid_amount'    => 35000.00,
            'balance_due'    => 35564.00,
            'payment_status' => 'partial',
            'notes'          => '50% Advance received. Balance due in 30 days.',
        ]);

        InvoiceItem::create([
            'invoice_id'     => $inv2->id,
            'product_id'     => $prod2->id,
            'product_name'   => $prod2->name,
            'hsn_code'       => '8443',
            'quantity'       => 2,
            'unit_price'     => 24800.00,
            'tax_rate'       => 18.00,
            'cgst_rate'      => 9.00,
            'sgst_rate'      => 9.00,
            'cgst_amount'    => 4464.00,
            'sgst_amount'    => 4464.00,
            'total_amount'   => 58528.00,
        ]);

        // 9. Seed Clean Services Catalog & AMC Contracts
        if (Schema::hasTable('business_services')) {
            BusinessService::create([
                'business_id'   => $bizId,
                'service_name'  => 'Comprehensive Hardware & Network AMC',
                'service_code'  => 'AMC-HW-COMP',
                'sac_code'      => '9987',
                'category'      => 'Maintenance',
                'billing_type'  => 'annually',
                'price'         => 120000.00,
                'gst_rate'      => 18.00,
                'description'   => 'Unlimited breakdown calls + 4 quarterly routine preventive visits + spare parts included.',
                'is_active'     => true,
            ]);

            BusinessService::create([
                'business_id'   => $bizId,
                'service_name'  => 'Server & Backup Management Retainer',
                'service_code'  => 'SRV-BACKUP',
                'sac_code'      => '9983',
                'category'      => 'Cloud & Infrastructure',
                'billing_type'  => 'monthly',
                'price'         => 15000.00,
                'gst_rate'      => 18.00,
                'description'   => 'Automated daily cloud backups, antivirus updates and disaster recovery checks.',
                'is_active'     => true,
            ]);
        }

        if (Schema::hasTable('amc_contracts')) {
            $amc = AmcContract::create([
                'business_id'          => $bizId,
                'party_id'             => $party1->id,
                'contract_number'      => 'AMC/2026/001',
                'title'                => 'Annual IT Maintenance & Server Support Agreement',
                'contract_type'        => 'Comprehensive',
                'start_date'           => now()->startOfYear()->format('Y-m-d'),
                'end_date'             => now()->endOfYear()->format('Y-m-d'),
                'contract_value'       => 120000.00,
                'tax_amount'           => 21600.00,
                'total_amount'         => 141600.00,
                'payment_status'       => 'paid',
                'billing_frequency'    => 'annually',
                'visits_per_year'      => 4,
                'visits_completed'     => 1,
                'status'               => 'active',
                'terms_and_conditions' => '2-hour emergency response for server failure, 24-hour SLA for workstations.',
            ]);

            if (Schema::hasTable('service_visits')) {
                ServiceVisit::create([
                    'business_id'         => $bizId,
                    'amc_contract_id'     => $amc->id,
                    'party_id'            => $party1->id,
                    'ticket_number'       => 'SRV-2026-001',
                    'service_date'        => now()->subDays(15)->format('Y-m-d'),
                    'visit_type'          => 'routine_amc',
                    'assigned_technician' => 'Vikram Joshi (Senior Engineer)',
                    'issue_description'   => 'Q1 Preventive Hardware Maintenance & Server Dust Cleanout',
                    'resolution_notes'    => 'Replaced thermal paste on Server 01. Verified RAID-5 health status: 100% OK.',
                    'status'              => 'completed',
                    'cost'                => 0.00,
                ]);

                ServiceVisit::create([
                    'business_id'         => $bizId,
                    'amc_contract_id'     => $amc->id,
                    'party_id'            => $party1->id,
                    'ticket_number'       => 'SRV-2026-002',
                    'service_date'        => now()->addDays(10)->format('Y-m-d'),
                    'visit_type'          => 'routine_amc',
                    'assigned_technician' => 'Vikram Joshi (Senior Engineer)',
                    'issue_description'   => 'Q2 Preventive Network Audit & Switch Firmware Upgrade',
                    'status'              => 'scheduled',
                    'cost'                => 0.00,
                ]);
            }
        }

        // 10. Seed Clean CRM Pipeline & Leads
        if (Schema::hasTable('crm_leads')) {
            $lead1 = CrmLead::create([
                'business_id'     => $bizId,
                'lead_name'       => 'Rajesh Singhania',
                'company_name'    => 'Apex Logistics Solutions Pvt Ltd',
                'email'           => 'rajesh@apexlogistics.demo',
                'phone'           => '+91 9820554433',
                'lead_source'     => 'Website Inquiry',
                'stage'           => 'proposal',
                'priority'        => 'hot',
                'estimated_value' => 380000.00,
                'expected_close_date' => now()->addDays(15)->format('Y-m-d'),
                'notes'           => 'Requires 25 user licenses + E-way bill auto generation module.',
            ]);

            CrmLead::create([
                'business_id'     => $bizId,
                'lead_name'       => 'Sunita Deshmukh',
                'company_name'    => 'Metro Care Diagnostic Centers',
                'email'           => 'sunita@metrocare.demo',
                'phone'           => '+91 9711223344',
                'lead_source'     => 'Referral',
                'stage'           => 'negotiation',
                'priority'        => 'hot',
                'estimated_value' => 650000.00,
                'expected_close_date' => now()->addDays(7)->format('Y-m-d'),
                'notes'           => 'Final price discussion scheduled with managing director.',
            ]);

            CrmLead::create([
                'business_id'     => $bizId,
                'lead_name'       => 'Anand Kulkarni',
                'company_name'    => 'Sunshine Solar Equipments',
                'email'           => 'anand@sunshinesolar.demo',
                'phone'           => '+91 9988776655',
                'lead_source'     => 'Cold Call',
                'stage'           => 'new',
                'priority'        => 'warm',
                'estimated_value' => 120000.00,
                'expected_close_date' => now()->addDays(30)->format('Y-m-d'),
                'notes'           => 'Sent introduction brochure and pricing catalog.',
            ]);

            CrmLead::create([
                'business_id'     => $bizId,
                'lead_name'       => 'Manoj Verma',
                'company_name'    => 'Verma Pharmaceuticals',
                'email'           => 'manoj@vermapharma.demo',
                'phone'           => '+91 9123456789',
                'lead_source'     => 'Exhibition',
                'stage'           => 'won',
                'priority'        => 'hot',
                'estimated_value' => 450000.00,
                'notes'           => 'Contract signed. Converted to active customer party.',
            ]);

            if (Schema::hasTable('crm_activities')) {
                CrmActivity::create([
                    'business_id'   => $bizId,
                    'crm_lead_id'   => $lead1->id,
                    'activity_type' => 'meeting',
                    'subject'       => 'Product Demo & Proposal Review',
                    'description'   => 'Walkthrough of Multi-branch GST Reconciliation features via Zoom.',
                    'due_date'      => now()->addDays(2),
                    'status'        => 'pending',
                    'created_by'    => 'Demo Admin',
                ]);
            }
        }

        // 11. Seed Clean CA Portal & CMA Data
        if (Schema::hasTable('ca_clients')) {
            $caClient = CaClient::create([
                'ca_user_id'          => $caUser->id,
                'linked_business_id'  => $bizId,
                'client_name'         => 'TaxKrit Demo Technologies Pvt Ltd',
                'trade_name'          => 'TaxKrit Demo Enterprise',
                'contact_person'      => 'Demo Business Owner',
                'email'               => self::DEMO_BUSINESS_EMAIL,
                'phone'               => '+91 9820000001',
                'gstin'               => '27AABCT1332L1Z1',
                'pan_number'          => 'AABCT1332L',
                'business_type'       => 'Pvt Ltd',
                'annual_turnover'     => 18500000.00,
                'state_code'          => '27',
                'state_name'          => 'Maharashtra',
                'city'                => 'Mumbai',
                'address'             => 'Tech Park, Andheri East, Mumbai',
                'filing_frequency'    => 'monthly',
                'gstr1_status'        => 'filed',
                'gstr3b_status'       => 'filed',
                'tax_audit_required'  => true,
                'status'              => 'active',
            ]);

            if (Schema::hasTable('ca_documents')) {
                CaDocument::create([
                    'ca_user_id'         => $caUser->id,
                    'ca_client_id'       => $caClient->id,
                    'document_name'      => 'Tax_Invoice_Sample_Audit.pdf',
                    'document_type'      => 'tax_invoice',
                    'file_path'          => 'demo/Tax_Invoice_Sample.pdf',
                    'file_size'          => 145200,
                    'mime_type'          => 'application/pdf',
                    'risk_level'         => 'verified',
                    'ai_provider_used'   => 'gemini_flash_ai',
                    'status'             => 'analyzed',
                    'extracted_data'     => [
                        'invoice_no'     => 'INV-2026-001',
                        'supplier_gstin' => '27AABCT1332L1Z1',
                        'buyer_gstin'    => '27AAACR7148Q1ZV',
                        'taxable_value'  => 129000.00,
                        'total_tax'      => 23220.00,
                        'total_amount'   => 152220.00,
                    ],
                    'analysis_result'    => [
                        'math_verified'  => true,
                        'itc_eligible'   => true,
                        'anomalies'      => [],
                        'audit_status'   => 'COMPLIANT',
                    ],
                ]);
            }
        }

        // 12. Save new reset timestamp
        $timestampData = [
            'last_reset_at'     => date('Y-m-d H:i:s'),
            'interval_minutes'  => self::RESET_INTERVAL_MINUTES,
            'business_id'       => $bizId,
            'ca_user_id'        => $caUser->id,
        ];
        @file_put_contents(self::getTimestampFilePath(), json_encode($timestampData, JSON_PRETTY_PRINT));

        return [
            'status'        => 'success',
            'message'       => 'Demo business and sample data successfully reset to clean state.',
            'last_reset_at' => $timestampData['last_reset_at'],
            'next_reset_at' => date('Y-m-d H:i:s', time() + (self::RESET_INTERVAL_MINUTES * 60)),
        ];
    } catch (\Throwable $e) {
        \Illuminate\Support\Facades\Log::error('DemoDataResetService Notice: ' . $e->getMessage());
        return [
            'status'  => 'error',
            'message' => 'Demo data reset notice: ' . $e->getMessage(),
        ];
    }
}
}
