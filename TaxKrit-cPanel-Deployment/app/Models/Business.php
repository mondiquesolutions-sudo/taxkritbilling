<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Business extends Model
{
    use HasFactory;

    /**
     * 7 Professional GST Invoice Theme Templates
     */
    public const INVOICE_THEMES = [
        'theme_1_gst_corporate' => [
            'name'        => 'Theme 1: Classic Corporate GST',
            'badge'       => 'Default A4 Corporate',
            'primary'     => '#4f46e5',
            'accent'      => '#0f172a',
            'description' => 'Structured corporate header with boxed statutory identifiers (GSTIN, PAN, CIN, FSSAI, DUNS, IEC) & HSN summary.',
        ],
        'theme_2_vyapar_modern' => [
            'name'        => 'Theme 2: Modern TaxKrit Emerald',
            'badge'       => 'Emerald Split Header',
            'primary'     => '#059669',
            'accent'      => '#064e3b',
            'description' => 'High-contrast emerald banner with dual-column party & NEFT/RTGS/IMPS bank settlement card.',
        ],
        'theme_3_tally_classic' => [
            'name'        => 'Theme 3: Tally Prime Traditional',
            'badge'       => 'Full Grid Boxed CA Style',
            'primary'     => '#1e293b',
            'accent'      => '#334155',
            'description' => 'Traditional Chartered Accountant & Tally-style full-grid bordered tax invoice with strict tabular alignment.',
        ],
        'theme_4_minimal_executive' => [
            'name'        => 'Theme 4: Executive Minimalist',
            'badge'       => 'Clean B2B Consulting',
            'primary'     => '#0284c7',
            'accent'      => '#0c4a6e',
            'description' => 'Ultra-clean whitespace layout ideal for IT, consulting, and modern B2B enterprises.',
        ],
        'theme_5_retail_thermal_pos' => [
            'name'        => 'Theme 5: Retail & Thermal POS',
            'badge'       => '80mm / A5 Fast Billing',
            'primary'     => '#ea580c',
            'accent'      => '#7c2d12',
            'description' => 'Compact high-speed counter & POS receipt layout with bold UPI QR & instant tax summary.',
        ],
        'theme_6_royal_exporter' => [
            'name'        => 'Theme 6: Royal Export & DGFT',
            'badge'       => 'Export / IEC / DUNS / FSSAI',
            'primary'     => '#b45309',
            'accent'      => '#451a03',
            'description' => 'Gold-accented exporter & FMCG layout highlighting IEC Code, D-U-N-S, FSSAI License, and NEFT/RTGS/IMPS details.',
        ],
        'theme_7_colorful_gradient' => [
            'name'        => 'Theme 7: Vibrant Brand Studio',
            'badge'       => 'Gradient Premium Banner',
            'primary'     => '#9333ea',
            'accent'      => '#be185d',
            'description' => 'Modern gradient header with stylized cards for GST breakdown, UPI QR, and Authorized Signatory.',
        ],
    ];

    protected $fillable = [
        'business_name', 'trade_name', 'business_type', 'industry_category',
        'logo_path', 'signature_path',
        'gstin', 'pan_number', 'pan_card_file', 'cin_number', 'fssai_license',
        'duns_number', 'iec_code', 'tan_number', 'msme_udyam_number', 'custom_identifiers',
        'email', 'phone', 'alternate_phone', 'website',
        'address_line1', 'address_line2', 'city', 'district', 'state_name', 'state_code', 'pincode', 'country',
        'bank_name', 'bank_branch', 'bank_account_name', 'bank_account_number', 'bank_ifsc_code', 'bank_swift_code', 'upi_id',
        'currency_code', 'currency_symbol', 'financial_year_start_month',
        'invoice_prefix', 'quotation_prefix', 'purchase_prefix', 'po_prefix', 'sales_return_prefix', 'receipt_prefix',
        'invoice_theme', 'invoice_settings',
        'terms_and_conditions', 'is_active',
    ];

    protected $casts = [
        'custom_identifiers' => 'array',
        'invoice_settings'   => 'array',
        'is_active'          => 'boolean',
    ];

    /**
     * Resolved Invoice Settings merged with sensible defaults
     */
    public function getResolvedInvoiceSettingsAttribute(): array
    {
        $themeKey = array_key_exists($this->invoice_theme ?? '', self::INVOICE_THEMES)
            ? $this->invoice_theme
            : 'theme_1_gst_corporate';

        $themeMeta = self::INVOICE_THEMES[$themeKey];

        $defaultAddress = collect([
            $this->address_line1,
            $this->city,
            $this->state_name,
            $this->pincode,
        ])->filter()->implode(', ');

        return array_merge([
            'theme'                        => $themeKey,
            'paper_size'                   => 'A4',
            'primary_color'                => $themeMeta['primary'],
            'accent_color'                 => $themeMeta['accent'],
            'show_logo'                    => true,
            'show_signature'               => true,
            'show_statutory_identifiers'   => true,
            'show_bank_neft_rtgs_details'  => true,
            'show_upi_qr'                  => true,
            'show_hsn_summary'             => true,
            'show_discount_column'         => true,
            'show_multi_unit_conversion'   => true,
            'show_amount_in_words'         => true,
            'show_billing_address'         => true,
            'show_shipping_address'        => true,
            'show_po_number'               => true,
            'show_transport'               => true,
            'show_eway_number'             => true,
            'default_billing_address'      => $defaultAddress,
            'default_shipping_address'     => $defaultAddress,
            'default_po_number'            => '',
            'default_transport'            => 'Road / Surface Transport',
            'default_eway_number'          => '',
            'copy_label'                   => 'ORIGINAL FOR RECIPIENT',
            'authorized_signatory_label'   => 'For ' . ($this->business_name ?: 'Authorized Signatory'),
            'footer_declaration'           => 'We declare that this invoice shows the actual price of the goods/services described and that all particulars are true and correct.',
        ], $this->invoice_settings ?? []);
    }

    public function activeLicense(): HasOne
    {
        return $this->hasOne(License::class)
            ->whereIn('status', ['active', 'trial'])
            ->where('expires_at', '>', now())
            ->latest('expires_at');
    }

    public function licenses(): HasMany
    {
        return $this->hasMany(License::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function parties(): HasMany
    {
        return $this->hasMany(Party::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function productGroups(): HasMany
    {
        return $this->hasMany(ProductGroup::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function paymentGateways(): HasMany
    {
        return $this->hasMany(PaymentGatewayConfig::class);
    }

    public function accounts(): HasMany
    {
        return $this->hasMany(Account::class);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(BusinessBranch::class);
    }
}
