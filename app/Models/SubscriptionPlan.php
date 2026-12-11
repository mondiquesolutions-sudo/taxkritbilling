<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriptionPlan extends Model
{
    use HasFactory;

    public const AVAILABLE_FEATURES = [
        'sales_billing'      => 'Sales & Billing (Invoices, Proforma, Quotations, Challans)',
        'pos_loyalty'        => 'POS & Loyalty Counter Billing',
        'gst_compliance'     => 'GST & Compliance (GSTR-1/2/3B & Tally Bridge)',
        'banking_tds'        => 'Banking, Bank Reconciliation AI & Payments',
        'accounting_reports' => 'P&L, Balance Sheet & WhatsApp/Email',
        'inventory_bom'      => 'Inventory, Batches, BOM, Suppliers & POs',
        'multi_branch'       => 'Multi-GSTIN Branches & Staff Matrix',
        'payroll_hr'         => 'Payroll & HR Management',
        'employee_portal'    => 'Employee Self-Service Portal (Attendance, Leaves & Salary Slips)',
        'leave_attendance'   => 'Leave & Attendance Management + Approval System',
        'crm_leads'          => 'Lead CRM, E-Com & Field Beat',
        'gem_contracts'      => 'GeM Contracts (AI & Local PDF Reader)',
        'ai_copilot'         => 'AI Copilot & Voice Accounting',
        'indian_gateways'    => 'Indian Payment Gateways & Business Settings',
    ];

    protected $fillable = [
        'name', 'code', 'description', 'price_monthly', 'price_3_months', 'price_6_months', 'price_yearly',
        'duration_days', 'max_users', 'max_invoices_per_month', 'max_products',
        'web_access', 'android_app_access', 'multi_payment_gateway',
        'gst_reports_enabled', 'features_json', 'is_active',
    ];

    protected $casts = [
        'price_monthly'        => 'decimal:2',
        'price_3_months'       => 'decimal:2',
        'price_6_months'       => 'decimal:2',
        'price_yearly'         => 'decimal:2',
        'web_access'           => 'boolean',
        'android_app_access'   => 'boolean',
        'multi_payment_gateway'=> 'boolean',
        'gst_reports_enabled'  => 'boolean',
        'features_json'        => 'array',
        'is_active'            => 'boolean',
    ];

    public function licenses()
    {
        return $this->hasMany(License::class);
    }

    public function getPriceForCycle(string $cycle): float
    {
        return match ($cycle) {
            'monthly'   => (float) $this->price_monthly,
            '3_months'  => (float) (($this->price_3_months && (float)$this->price_3_months > 0) ? $this->price_3_months : round((float)$this->price_monthly * 3 * 0.95, 2)),
            '6_months'  => (float) (($this->price_6_months && (float)$this->price_6_months > 0) ? $this->price_6_months : round((float)$this->price_monthly * 6 * 0.90, 2)),
            'yearly'    => (float) $this->price_yearly,
            default     => (float) $this->price_yearly,
        };
    }

    public static function getDaysForCycle(string $cycle): int
    {
        return match ($cycle) {
            'monthly'  => 30,
            '3_months' => 90,
            '6_months' => 180,
            'yearly'   => 365,
            default    => 365,
        };
    }
}
