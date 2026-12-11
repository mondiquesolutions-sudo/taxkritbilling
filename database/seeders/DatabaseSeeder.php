<?php

namespace Database\Seeders;

use App\Models\CommunicationConfig;
use App\Models\PaymentGatewayConfig;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's clean production database.
     * All demo products, demo parties, demo business users, and demo vouchers are cleared.
     * Only the SuperAdmin master account, subscription plans, and SaaS configurations are created.
     */
    public function run(): void
    {
        // 1. Create Requested Global SuperAdmin Master Account & Default Business
        $business = \App\Models\Business::firstOrCreate(
            ['email' => 'business@taxkritbilling.com'],
            [
                'business_name' => 'TaxKrit Global Enterprises',
                'trade_name'    => 'TaxKrit GST ERP',
                'phone'         => '+91 9820000001',
                'state_code'    => '27',
                'state_name'    => 'Maharashtra',
                'city'          => 'Mumbai',
                'pincode'       => '400001',
                'address_line1' => 'Headquarters, TaxKrit Plaza',
            ]
        );

        $superAdmin = User::updateOrCreate(
            ['email' => env('SUPERADMIN_EMAIL', 'taxkritbilling@gmail.com')],
            [
                'name'        => 'SuperAdmin',
                'phone'       => '+91 9820000001',
                'password'    => Hash::make(env('SUPERADMIN_PASSWORD', 'Adminsuper@123')),
                'role'        => 'superadmin',
                'business_id' => $business->id,
                'is_active'   => true,
            ]
        );

        // Pre-seeded Business Admin Accounts (for immediate out-of-the-box mobile & web login)
        User::updateOrCreate(
            ['email' => 'business@taxkritbilling.com'],
            [
                'name'        => 'Business Admin',
                'phone'       => '+91 9820000001',
                'password'    => Hash::make('Adminsuper@123'),
                'role'        => 'business_admin',
                'business_id' => $business->id,
                'is_active'   => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'customercaremsopl@gmail.com'],
            [
                'name'        => 'Customer Care Admin',
                'phone'       => '+91 9820000001',
                'password'    => Hash::make('Adminsuper@123'),
                'role'        => 'business_admin',
                'business_id' => $business->id,
                'is_active'   => true,
            ]
        );

        // 2. Create Software Subscription Plans
        SubscriptionPlan::firstOrCreate(
            ['code' => 'STARTER_ANNUAL'],
            [
                'name'                   => 'Starter GST Billing (Web + Android)',
                'description'            => 'Ideal for single-branch traders & wholesalers',
                'price_monthly'          => 999.00,
                'price_yearly'           => 9999.00,
                'duration_days'          => 365,
                'max_users'              => 5,
                'max_invoices_per_month' => 1500,
                'max_products'           => 5000,
                'web_access'             => true,
                'android_app_access'     => true,
                'multi_payment_gateway'  => true,
                'gst_reports_enabled'    => true,
            ]
        );

        SubscriptionPlan::firstOrCreate(
            ['code' => 'ENTERPRISE_ERP'],
            [
                'name'                   => 'Enterprise Multi-User ERP & GST Suite',
                'description'            => 'Unlimited GST 1/2/3B, Full Accounting, Multi-Unit Inventory & Multi-Branch Management',
                'price_monthly'          => 2499.00,
                'price_yearly'           => 24999.00,
                'duration_days'          => 365,
                'max_users'              => 25,
                'max_invoices_per_month' => 50000,
                'max_products'           => 100000,
                'web_access'             => true,
                'android_app_access'     => true,
                'multi_payment_gateway'  => true,
                'gst_reports_enabled'    => true,
            ]
        );

        $enterprisePlan = SubscriptionPlan::where('code', 'ENTERPRISE_ERP')->first();
        \App\Models\License::firstOrCreate(
            ['business_id' => $business->id],
            [
                'subscription_plan_id' => $enterprisePlan->id,
                'license_key'          => 'VYPR-ENTERPRISE-MASTER-KEY-2026',
                'status'               => 'active',
                'starts_at'            => now(),
                'expires_at'           => now()->addYears(10),
                'max_android_devices'  => 50,
            ]
        );

        // 3. Configure SuperAdmin Outbound SMTP Mail Configuration
        CommunicationConfig::updateOrCreate(
            ['business_id' => null],
            [
                'mail_mailer'                => env('MAIL_MAILER', 'smtp'),
                'mail_host'                  => env('MAIL_HOST', 'smtp.gmail.com'),
                'mail_port'                  => (int) env('MAIL_PORT', 587),
                'mail_username'              => env('MAIL_USERNAME', 'care.mondique@gmail.com'),
                'mail_password'              => env('MAIL_PASSWORD', ''),
                'mail_encryption'            => env('MAIL_ENCRYPTION', 'tls'),
                'mail_from_address'          => env('MAIL_FROM_ADDRESS', 'care.mondique@gmail.com'),
                'mail_from_name'             => env('MAIL_FROM_NAME', 'TaxKrit GST & License Desk'),
                'mail_reply_to_address'      => 'care.mondique@gmail.com',
                'mail_cc_admin_address'      => 'care.mondique@gmail.com',
                'mail_enabled'               => true,
                'mail_send_on_license_issue' => true,
                'mail_send_on_invoice'        => true,
                'mail_footer_signature'      => "Warm Regards,\nTaxKrit Enterprise GST & License Desk\nSupport: care.mondique@gmail.com",
            ]
        );

        // 4. Configure Global SaaS Payment Gateways (7 Indian Gateways)
        $gateways = [
            ['razorpay', 'Razorpay (Cards, UPI, NetBanking)', null, false, false],
            ['phonepe', 'PhonePe PG (UPI Intent & QR)', null, false, false],
            ['paytm', 'Paytm Payment Gateway', null, false, false],
            ['cashfree', 'Cashfree Payments PG', null, false, false],
            ['instamojo', 'Instamojo Smart Collect', null, false, false],
            ['upi_qr', 'Dynamic BHIM UPI QR (Zero MDR)', 'care.mondique@okhdfcbank', false, false],
            ['bank_transfer', 'NEFT / RTGS / IMPS Direct Bank Transfer', null, false, false],
        ];

        foreach ($gateways as [$gw, $label, $keyId, $enabled, $default]) {
            PaymentGatewayConfig::updateOrCreate(
                ['business_id' => null, 'gateway_name' => $gw],
                [
                    'display_label'         => $label,
                    'environment'           => 'sandbox',
                    'key_id_or_merchant_id' => $keyId,
                    'key_secret_or_salt'    => null,
                    'is_enabled'            => $enabled,
                    'is_default'            => $default,
                ]
            );
        }

        // NOTE: ALL DEMO BUSINESSES, DEMO BRANCHES, DEMO USERS, DEMO PRODUCTS,
        // DEMO PARTIES, AND DEMO TRANSACTIONS ARE COMPLETELY REMOVED!
    }
}
