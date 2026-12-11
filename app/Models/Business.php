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
     * Professional GST Invoice Theme Templates (Including 2 Official E-Way Bill Layouts)
     */
    public const INVOICE_THEMES = [
        'eway_bill_standard' => [
            'name'        => 'Theme 1: E-Way Bill Standard (Govt NIC Layout)',
            'badge'       => 'NIC Official E-Way Bill',
            'primary'     => '#1e3a8a',
            'accent'      => '#0f172a',
            'description' => 'Official Government of India NIC E-Way Bill format with Barcode, Part-A Supplier/Recipient details, and Part-B Transporter/Vehicle details.',
        ],
        'eway_bill_detailed' => [
            'name'        => 'Theme 2: E-Way Bill Detailed (Consignment Matrix)',
            'badge'       => 'E-Way Bill + HSN Grid',
            'primary'     => '#0f766e',
            'accent'      => '#134e4a',
            'description' => 'Comprehensive E-Way Bill layout combining official transport metadata with full line-item tax breakdown and batch numbers.',
        ],
        'classic_tally_gst' => [
            'name'        => 'Theme 3: Tally Classic Boxed Ledger',
            'badge'       => 'TallyPrime Full Grid',
            'primary'     => '#1e293b',
            'accent'      => '#334155',
            'description' => 'Traditional Chartered Accountant & Tally-style full-grid bordered tax invoice with strict tabular alignment and debit/credit ledger style.',
        ],
        'thermal_pos_80mm' => [
            'name'        => 'Theme 4: Thermal POS 80mm Counter Slip',
            'badge'       => '80mm Roll / Counter POS',
            'primary'     => '#ea580c',
            'accent'      => '#7c2d12',
            'description' => 'Compact continuous roll receipt format designed for thermal POS printers, fast retail billing, and instant UPI QR scan.',
        ],
        'modern_gradient' => [
            'name'        => 'Theme 5: Modern Vibrant Gradient',
            'badge'       => 'Indigo-Cyan Premium',
            'primary'     => '#4f46e5',
            'accent'      => '#06b6d4',
            'description' => 'Stunning modern gradient banner with stylized metric cards for GST breakdown, digital signatures, and direct payment link.',
        ],
        'corporate_minimal' => [
            'name'        => 'Theme 6: Corporate Minimalist Monochrome',
            'badge'       => 'Clean B2B Consulting',
            'primary'     => '#0f172a',
            'accent'      => '#475569',
            'description' => 'Ultra-clean monochrome whitespace layout tailored for corporate IT, chartered accounting firms, and consulting enterprises.',
        ],
        'compact_retail_tax' => [
            'name'        => 'Theme 7: Compact Retail High-Density',
            'badge'       => 'A5 / Retail Split Grid',
            'primary'     => '#2563eb',
            'accent'      => '#1d4ed8',
            'description' => 'High-density layout engineered to fit high-volume retail transactions, discounts, and itemized taxes onto a single page.',
        ],
        'bold_contrast_dark' => [
            'name'        => 'Theme 8: Bold Contrast Slate & Gold',
            'badge'       => 'High-Contrast Executive',
            'primary'     => '#0f172a',
            'accent'      => '#d97706',
            'description' => 'Sophisticated dark slate header band with golden accents, highlighted statutory credentials, and dual bank settlement cards.',
        ],
        'export_international' => [
            'name'        => 'Theme 9: International Commercial Export',
            'badge'       => 'DGFT / Customs / Dual Currency',
            'primary'     => '#b45309',
            'accent'      => '#78350f',
            'description' => 'Global trade commercial invoice featuring Dual Currency, Port of Loading/Discharge, Country of Origin, IEC Code, AD Code, and Incoterms.',
        ],
        'theme_1_gst_corporate' => [
            'name'        => 'Classic Corporate GST',
            'badge'       => 'Default A4 Corporate',
            'primary'     => '#4f46e5',
            'accent'      => '#0f172a',
            'description' => 'Structured corporate header with boxed statutory identifiers (GSTIN, PAN, CIN, FSSAI, DUNS, IEC) & HSN summary.',
        ],
        'theme_2_vyapar_modern' => [
            'name'        => 'Modern TaxKrit Emerald',
            'badge'       => 'Emerald Split Header',
            'primary'     => '#059669',
            'accent'      => '#064e3b',
            'description' => 'High-contrast emerald banner with dual-column party & NEFT/RTGS/IMPS bank settlement card.',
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
        'invoice_prefix', 'proforma_prefix', 'quotation_prefix', 'purchase_prefix', 'po_prefix', 'sales_return_prefix', 'receipt_prefix',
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

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(BusinessBankAccount::class);
    }

    /**
     * Determine if this Business's active subscription/license authorizes a given feature.
     */
    public function hasFeature(string $featureKey): bool
    {
        $license = $this->activeLicense;
        if (!$license) {
            return true;
        }

        $planFeatures = $license->relationLoaded('plan')
            ? $license->plan?->features_json
            : $license->plan()->value('features_json');

        if (is_array($planFeatures) && count($planFeatures) > 0) {
            return in_array($featureKey, $planFeatures, true);
        }

        $allowed = $license->allowed_modules;
        if (is_array($allowed) && count($allowed) > 0) {
            $knownKeys = array_keys(SubscriptionPlan::AVAILABLE_FEATURES);
            if (count(array_intersect($allowed, $knownKeys)) > 0) {
                return in_array($featureKey, $allowed, true);
            }
        }

        return true;
    }

    public function getAllowedFeaturesAttribute(): array
    {
        $allKeys = array_keys(SubscriptionPlan::AVAILABLE_FEATURES);
        return array_values(array_filter($allKeys, fn ($k) => $this->hasFeature($k)));
    }
}
