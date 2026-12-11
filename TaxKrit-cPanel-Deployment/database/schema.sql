-- =============================================================================
-- TAXKRIT GST & ERP SYSTEM - COMPLETE MYSQL SCHEMA
-- Tagline: SIMPLIFY TAX. EMPOWER TOMORROW.
-- Covers: SuperAdmin, License Management, Business Profile (GSTIN/PAN/CIN/FSSAI/DUNS/IEC),
-- Client & Vendor Master, Inventory (Multi-Unit & HSN), Invoicing (Sales, Purchase,
-- Sales Return, Purchase Order, Quotation, Payment Received) with 7 Theme Templates,
-- GST (GSTR-1, 2, 3B), Accounting (Chart of Accounts, Double-Entry Ledgers, P&L, Balance Sheet),
-- and 7 Payment Gateways (Razorpay, PhonePe, Paytm, Cashfree, Instamojo, UPI QR, NEFT/RTGS/IMPS Bank)
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. SUPERADMIN: SUBSCRIPTION PLANS & SOFTWARE LICENSES
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `subscription_plans` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `code` VARCHAR(50) NOT NULL UNIQUE,
    `description` TEXT NULL,
    `price_monthly` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `price_yearly` DECIMAL(12, 2) NOT NULL DEFAULT 0.00,
    `duration_days` INT NOT NULL DEFAULT 365,
    `max_users` INT NOT NULL DEFAULT 5,
    `max_invoices_per_month` INT NOT NULL DEFAULT 1000,
    `max_products` INT NOT NULL DEFAULT 5000,
    `web_access` BOOLEAN NOT NULL DEFAULT TRUE,
    `android_app_access` BOOLEAN NOT NULL DEFAULT TRUE,
    `multi_payment_gateway` BOOLEAN NOT NULL DEFAULT TRUE,
    `gst_reports_enabled` BOOLEAN NOT NULL DEFAULT TRUE,
    `features_json` JSON NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. BUSINESS PROFILES (TENANTS) WITH FULL STATUTORY IDENTIFIERS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `businesses` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_name` VARCHAR(200) NOT NULL,
    `trade_name` VARCHAR(200) NULL,
    `business_type` ENUM('proprietorship', 'partnership', 'llp', 'pvt_ltd', 'public_ltd', 'trust', 'other') NOT NULL DEFAULT 'pvt_ltd',
    `industry_category` VARCHAR(100) NULL,
    `logo_path` VARCHAR(255) NULL,
    `signature_path` VARCHAR(255) NULL,

    -- Statutory & Compliance Registrations
    `gstin` VARCHAR(20) NULL COMMENT '15-digit Goods & Services Tax ID',
    `pan_number` VARCHAR(15) NULL COMMENT '10-character Permanent Account Number',
    `pan_card_file` VARCHAR(255) NULL COMMENT 'Uploaded PAN Card attachment',
    `cin_number` VARCHAR(30) NULL COMMENT '21-digit Company Identification Number (MCA)',
    `fssai_license` VARCHAR(30) NULL COMMENT '14-digit FSSAI Food License Number',
    `duns_number` VARCHAR(20) NULL COMMENT '9-digit Dun & Bradstreet D-U-N-S Number',
    `iec_code` VARCHAR(20) NULL COMMENT '10-digit Importer Exporter Code (DGFT)',
    `tan_number` VARCHAR(15) NULL COMMENT 'Tax Deduction and Collection Account Number',
    `msme_udyam_number` VARCHAR(30) NULL COMMENT 'MSME / Udyam Registration Number',
    `custom_identifiers` JSON NULL COMMENT 'Any additional registration cards/numbers',

    -- Contact & Address (State Code is critical for CGST/SGST vs IGST calculation)
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(25) NOT NULL,
    `alternate_phone` VARCHAR(25) NULL,
    `website` VARCHAR(150) NULL,
    `address_line1` VARCHAR(255) NOT NULL,
    `address_line2` VARCHAR(255) NULL,
    `city` VARCHAR(100) NOT NULL,
    `district` VARCHAR(100) NULL,
    `state_name` VARCHAR(100) NOT NULL,
    `state_code` VARCHAR(5) NOT NULL DEFAULT '27' COMMENT 'GST State Code e.g. 27 for Maharashtra, 07 for Delhi',
    `pincode` VARCHAR(15) NOT NULL,
    `country` VARCHAR(100) NOT NULL DEFAULT 'India',

    -- NEFT / RTGS / IMPS Bank Account & UPI Settlement Details
    `bank_name` VARCHAR(150) NULL,
    `bank_branch` VARCHAR(150) NULL COMMENT 'NEFT/RTGS/IMPS Bank Branch Name',
    `bank_account_name` VARCHAR(150) NULL COMMENT 'NEFT/RTGS/IMPS Beneficiary Account Holder Name',
    `bank_account_number` VARCHAR(50) NULL COMMENT 'NEFT/RTGS/IMPS Account Number',
    `bank_ifsc_code` VARCHAR(20) NULL COMMENT '11-Character IFSC Code for NEFT/RTGS/IMPS',
    `bank_swift_code` VARCHAR(20) NULL,
    `upi_id` VARCHAR(100) NULL,

    -- Invoice Settings & 7 Theme Templates
    `currency_code` VARCHAR(10) NOT NULL DEFAULT 'INR',
    `currency_symbol` VARCHAR(10) NOT NULL DEFAULT '₹',
    `financial_year_start_month` TINYINT NOT NULL DEFAULT 4 COMMENT 'April = 4',
    `invoice_prefix` VARCHAR(20) NOT NULL DEFAULT 'INV-',
    `quotation_prefix` VARCHAR(20) NOT NULL DEFAULT 'QTN-',
    `purchase_prefix` VARCHAR(20) NOT NULL DEFAULT 'PUR-',
    `po_prefix` VARCHAR(20) NOT NULL DEFAULT 'PO-',
    `sales_return_prefix` VARCHAR(20) NOT NULL DEFAULT 'SRN-',
    `receipt_prefix` VARCHAR(20) NOT NULL DEFAULT 'RCP-',
    `invoice_theme` VARCHAR(50) NOT NULL DEFAULT 'theme_1_gst_corporate' COMMENT '1 of 7 Invoice Theme Templates',
    `invoice_settings` JSON NULL COMMENT 'Paper size, colors, show/hide toggles, custom declaration, copy labels',
    `terms_and_conditions` TEXT NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. SOFTWARE LICENSES (ISSUED BY SUPERADMIN TO BUSINESSES)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `licenses` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `subscription_plan_id` BIGINT UNSIGNED NOT NULL,
    `license_key` VARCHAR(64) NOT NULL UNIQUE COMMENT 'Format: VYPR-XXXX-XXXX-XXXX-XXXX',
    `status` ENUM('active', 'expired', 'suspended', 'revoked', 'trial') NOT NULL DEFAULT 'active',
    `starts_at` DATETIME NOT NULL,
    `expires_at` DATETIME NOT NULL,
    `max_users` INT NOT NULL DEFAULT 5,
    `max_android_devices` INT NOT NULL DEFAULT 3,
    `activated_android_devices` JSON NULL COMMENT 'List of bound Android device IDs',
    `allowed_modules` JSON NULL COMMENT '["invoicing","gst","accounting","inventory","gateways","android"]',
    `last_verified_at` DATETIME NULL,
    `notes` TEXT NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`subscription_plan_id`) REFERENCES `subscription_plans`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. USERS (SUPERADMIN & BUSINESS STAFF USERS ONLY — NO CLIENT/VENDOR PORTAL)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NULL COMMENT 'NULL for Global SuperAdmin',
    `name` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `phone` VARCHAR(25) NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('superadmin', 'business_admin', 'accountant', 'sales_executive', 'inventory_manager') NOT NULL DEFAULT 'business_admin',
    `android_device_id` VARCHAR(100) NULL,
    `fcm_token` VARCHAR(255) NULL,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `last_login_at` DATETIME NULL,
    `remember_token` VARCHAR(100) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. CLIENT & VENDOR MANAGEMENT (PARTIES)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `parties` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `party_code` VARCHAR(30) NOT NULL,
    `party_type` ENUM('client', 'vendor', 'both') NOT NULL DEFAULT 'client',
    `name` VARCHAR(200) NOT NULL,
    `company_name` VARCHAR(200) NULL,
    `contact_person` VARCHAR(150) NULL,
    `email` VARCHAR(150) NULL,
    `phone` VARCHAR(25) NOT NULL,
    `whatsapp_number` VARCHAR(25) NULL,

    -- Tax & Statutory Details for B2B / B2C GST Classification
    `gst_registration_type` ENUM('registered_regular', 'registered_composition', 'unregistered', 'consumer', 'overseas', 'sez') NOT NULL DEFAULT 'registered_regular',
    `gstin` VARCHAR(20) NULL,
    `pan_number` VARCHAR(15) NULL,
    `fssai_license` VARCHAR(30) NULL,
    `duns_number` VARCHAR(20) NULL,
    `iec_code` VARCHAR(20) NULL,
    `cin_number` VARCHAR(30) NULL,

    -- Billing & Shipping Addresses
    `billing_address` TEXT NULL,
    `billing_city` VARCHAR(100) NULL,
    `billing_state_name` VARCHAR(100) NOT NULL,
    `billing_state_code` VARCHAR(5) NOT NULL DEFAULT '27',
    `billing_pincode` VARCHAR(15) NULL,
    `billing_country` VARCHAR(100) NOT NULL DEFAULT 'India',
    `shipping_address` TEXT NULL,
    `shipping_city` VARCHAR(100) NULL,
    `shipping_state_name` VARCHAR(100) NULL,
    `shipping_state_code` VARCHAR(5) NULL,
    `shipping_pincode` VARCHAR(15) NULL,

    -- Credit & Financial Balance Tracking
    `credit_limit` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `credit_period_days` INT NOT NULL DEFAULT 30,
    `opening_balance` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `opening_balance_type` ENUM('receivable', 'payable') NOT NULL DEFAULT 'receivable',
    `current_receivable` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `current_payable` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,

    -- Vendor Bank Details (for Payouts / Purchase Settlements)
    `bank_account_number` VARCHAR(50) NULL,
    `bank_ifsc_code` VARCHAR(20) NULL,
    `bank_name` VARCHAR(150) NULL,
    `upi_id` VARCHAR(100) NULL,

    `portal_access` BOOLEAN NOT NULL DEFAULT TRUE,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    INDEX `idx_party_business_type` (`business_id`, `party_type`),
    INDEX `idx_party_gstin` (`gstin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. INVENTORY MANAGEMENT: PRODUCT GROUPS, UNITS, MULTI-UNIT CONVERSIONS & PRODUCTS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `product_groups` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `code` VARCHAR(50) NULL,
    `parent_id` BIGINT UNSIGNED NULL,
    `description` TEXT NULL,
    `default_hsn_code` VARCHAR(20) NULL,
    `default_gst_rate` DECIMAL(5, 2) NOT NULL DEFAULT 18.00,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`parent_id`) REFERENCES `product_groups`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `units` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(50) NOT NULL COMMENT 'e.g. Pieces, Box, Kilogram, Gram, Litre, Bag',
    `short_name` VARCHAR(20) NOT NULL COMMENT 'e.g. PCS, BOX, KG, GM, LTR, BAG',
    `uqc_code` VARCHAR(15) NOT NULL DEFAULT 'PCS' COMMENT 'GST Official Unit Quantity Code (PCS, KGS, BOX, NOS, MTR)',
    `allow_decimal` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `product_group_id` BIGINT UNSIGNED NOT NULL,
    `item_type` ENUM('product', 'service') NOT NULL DEFAULT 'product',
    `name` VARCHAR(200) NOT NULL,
    `sku` VARCHAR(80) NOT NULL,
    `barcode` VARCHAR(80) NULL,
    `hsn_sac_code` VARCHAR(20) NOT NULL COMMENT 'HSN for Goods / SAC for Services',
    `description` TEXT NULL,

    -- Multi-Unit Configuration (Primary & Secondary Unit with Conversion Factor)
    `primary_unit_id` BIGINT UNSIGNED NOT NULL,
    `secondary_unit_id` BIGINT UNSIGNED NULL,
    `conversion_rate` DECIMAL(12, 4) NOT NULL DEFAULT 1.0000 COMMENT '1 Secondary Unit = X Primary Units (e.g. 1 BOX = 12 PCS)',

    -- Purchase & Sales Pricing (Primary & Secondary Unit)
    `purchase_price` DECIMAL(15, 2) NOT NULL DEFAULT 0.00 COMMENT 'Purchase price per primary unit',
    `purchase_tax_inclusive` BOOLEAN NOT NULL DEFAULT FALSE,
    `sales_price` DECIMAL(15, 2) NOT NULL DEFAULT 0.00 COMMENT 'Sales price per primary unit',
    `sales_tax_inclusive` BOOLEAN NOT NULL DEFAULT FALSE,
    `mrp` DECIMAL(15, 2) NULL,
    `wholesale_price` DECIMAL(15, 2) NULL,
    `secondary_unit_sales_price` DECIMAL(15, 2) NULL COMMENT 'Optional override price per secondary unit (e.g. Box price)',

    -- GST Rates & Cess
    `tax_preference` ENUM('taxable', 'exempt', 'nil_rated', 'non_gst') NOT NULL DEFAULT 'taxable',
    `gst_rate` DECIMAL(5, 2) NOT NULL DEFAULT 18.00 COMMENT 'Total GST % (e.g., 0, 5, 12, 18, 28)',
    `cgst_rate` DECIMAL(5, 2) NOT NULL DEFAULT 9.00,
    `sgst_rate` DECIMAL(5, 2) NOT NULL DEFAULT 9.00,
    `igst_rate` DECIMAL(5, 2) NOT NULL DEFAULT 18.00,
    `cess_rate` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,

    -- Stock Tracking (Always stored in Primary Unit for accuracy, convertible to Secondary)
    `opening_stock` DECIMAL(15, 3) NOT NULL DEFAULT 0.000,
    `opening_stock_value` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `current_stock` DECIMAL(15, 3) NOT NULL DEFAULT 0.000,
    `reorder_level` DECIMAL(15, 3) NOT NULL DEFAULT 10.000,

    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_group_id`) REFERENCES `product_groups`(`id`),
    FOREIGN KEY (`primary_unit_id`) REFERENCES `units`(`id`),
    FOREIGN KEY (`secondary_unit_id`) REFERENCES `units`(`id`) ON DELETE SET NULL,
    INDEX `idx_product_hsn` (`business_id`, `hsn_sac_code`),
    INDEX `idx_product_group` (`business_id`, `product_group_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Additional Alternate Units table for products with 3+ units (e.g., Piece, Strip, Box, Carton)
CREATE TABLE IF NOT EXISTS `product_unit_conversions` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `product_id` BIGINT UNSIGNED NOT NULL,
    `unit_id` BIGINT UNSIGNED NOT NULL,
    `conversion_factor` DECIMAL(12, 4) NOT NULL COMMENT '1 of this unit = X primary units',
    `purchase_price` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `sales_price` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`unit_id`) REFERENCES `units`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `stock_movements` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `product_id` BIGINT UNSIGNED NOT NULL,
    `voucher_type` ENUM('opening', 'sales', 'purchase', 'sales_return', 'purchase_return', 'adjustment') NOT NULL,
    `voucher_id` BIGINT UNSIGNED NULL,
    `unit_id` BIGINT UNSIGNED NOT NULL,
    `quantity_entered` DECIMAL(15, 3) NOT NULL,
    `primary_unit_quantity` DECIMAL(15, 3) NOT NULL COMMENT 'Positive for IN, Negative for OUT',
    `unit_cost` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `balance_after` DECIMAL(15, 3) NOT NULL,
    `movement_date` DATE NOT NULL,
    `remarks` VARCHAR(255) NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. UNIFIED INVOICE & DOCUMENT ENGINE
-- Supports: Sales Invoice, Purchase Bill, Sales Return (Credit Note),
-- Purchase Order (PO), Quotation / Estimate
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `invoices` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `party_id` BIGINT UNSIGNED NOT NULL,
    `document_type` ENUM('sales_invoice', 'purchase_bill', 'sales_return', 'purchase_return', 'purchase_order', 'quotation') NOT NULL,
    `document_number` VARCHAR(50) NOT NULL,
    `reference_number` VARCHAR(50) NULL COMMENT 'Supplier Invoice No or Original Invoice No for Returns',
    `parent_invoice_id` BIGINT UNSIGNED NULL COMMENT 'Links Sales Return to Sales Invoice, or Sales Invoice to Quotation/PO',
    `document_date` DATE NOT NULL,
    `due_date` DATE NULL,

    -- Place of Supply & GST Supply Classification
    `billing_state_code` VARCHAR(5) NOT NULL,
    `place_of_supply_state_code` VARCHAR(5) NOT NULL,
    `place_of_supply_name` VARCHAR(100) NOT NULL,
    `is_inter_state` BOOLEAN NOT NULL DEFAULT FALSE COMMENT 'TRUE = IGST applies; FALSE = CGST + SGST applies',
    `reverse_charge` BOOLEAN NOT NULL DEFAULT FALSE,
    `gst_supply_type` ENUM('B2B', 'B2CL', 'B2CS', 'EXP', 'SEZ', 'NIL') NOT NULL DEFAULT 'B2B',
    `irn_number` VARCHAR(100) NULL COMMENT 'e-Invoice IRN hash',
    `eway_bill_number` VARCHAR(30) NULL,
    `po_number` VARCHAR(60) NULL COMMENT 'Buyer Purchase Order (PO) Number',
    `po_date` DATE NULL COMMENT 'Buyer Purchase Order Date',
    `transport_details` VARCHAR(150) NULL COMMENT 'Transporter Name / Vehicle Number / Mode',
    `billing_address` TEXT NULL,
    `shipping_address` TEXT NULL,
    `vendor_bill_path` VARCHAR(255) NULL COMMENT 'Uploaded vendor purchase bill PDF or image file path',

    -- Financial Summary
    `subtotal_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `taxable_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `cgst_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `sgst_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `igst_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `cess_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `total_tax_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `shipping_charges` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `round_off` DECIMAL(8, 2) NOT NULL DEFAULT 0.00,
    `grand_total` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `paid_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `balance_due` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,

    `payment_status` ENUM('unpaid', 'partial', 'paid', 'cancelled', 'not_applicable') NOT NULL DEFAULT 'unpaid',
    `document_status` ENUM('draft', 'confirmed', 'sent', 'converted', 'cancelled') NOT NULL DEFAULT 'confirmed',
    `notes` TEXT NULL,
    `terms_and_conditions` TEXT NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`party_id`) REFERENCES `parties`(`id`),
    FOREIGN KEY (`parent_invoice_id`) REFERENCES `invoices`(`id`) ON DELETE SET NULL,
    UNIQUE KEY `uk_business_doc_num` (`business_id`, `document_type`, `document_number`),
    INDEX `idx_invoice_dates` (`business_id`, `document_type`, `document_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `invoice_items` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `invoice_id` BIGINT UNSIGNED NOT NULL,
    `product_id` BIGINT UNSIGNED NOT NULL,
    `item_name` VARCHAR(200) NOT NULL,
    `description` TEXT NULL,
    `hsn_sac_code` VARCHAR(20) NOT NULL,
    `unit_id` BIGINT UNSIGNED NOT NULL,
    `unit_short_name` VARCHAR(20) NOT NULL,
    `conversion_to_primary` DECIMAL(12, 4) NOT NULL DEFAULT 1.0000,
    `quantity` DECIMAL(15, 3) NOT NULL,
    `primary_unit_quantity` DECIMAL(15, 3) NOT NULL,
    `unit_price` DECIMAL(15, 2) NOT NULL,
    `purchase_cost_at_sale` DECIMAL(15, 2) NOT NULL DEFAULT 0.00 COMMENT 'Used for accurate Item-wise Profit & COGS',
    `discount_percent` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
    `discount_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `taxable_value` DECIMAL(15, 2) NOT NULL,
    `gst_rate` DECIMAL(5, 2) NOT NULL DEFAULT 18.00,
    `cgst_rate` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
    `cgst_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `sgst_rate` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
    `sgst_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `igst_rate` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
    `igst_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `cess_rate` DECIMAL(5, 2) NOT NULL DEFAULT 0.00,
    `cess_amount` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `line_total` DECIMAL(15, 2) NOT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`),
    FOREIGN KEY (`unit_id`) REFERENCES `units`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. PAYMENT RECEIVED, PAYOUTS & MULTI-GATEWAY CONFIGURATION (7 INDIAN GATEWAYS)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payment_gateway_configs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `gateway_name` ENUM('razorpay', 'phonepe', 'paytm', 'cashfree', 'instamojo', 'upi_qr', 'bank_transfer') NOT NULL,
    `display_label` VARCHAR(100) NOT NULL,
    `environment` ENUM('sandbox', 'production') NOT NULL DEFAULT 'sandbox',
    `key_id_or_merchant_id` VARCHAR(255) NULL,
    `key_secret_or_salt` VARCHAR(255) NULL,
    `webhook_secret` VARCHAR(255) NULL,
    `bank_account_name` VARCHAR(150) NULL COMMENT 'NEFT/RTGS/IMPS Account Name',
    `bank_account_number` VARCHAR(50) NULL COMMENT 'NEFT/RTGS/IMPS Account Number',
    `bank_ifsc_code` VARCHAR(20) NULL COMMENT 'NEFT/RTGS/IMPS IFSC Code',
    `bank_branch` VARCHAR(150) NULL COMMENT 'NEFT/RTGS/IMPS Bank & Branch Name',
    `additional_config` JSON NULL COMMENT 'Salt index, website, industry_type, UPI VPA, NEFT/RTGS/IMPS details',
    `is_enabled` BOOLEAN NOT NULL DEFAULT FALSE,
    `is_default` BOOLEAN NOT NULL DEFAULT FALSE,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_business_gateway` (`business_id`, `gateway_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `payments` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `party_id` BIGINT UNSIGNED NOT NULL,
    `invoice_id` BIGINT UNSIGNED NULL COMMENT 'Nullable for advance payments on account',
    `payment_number` VARCHAR(50) NOT NULL,
    `payment_type` ENUM('payment_received', 'payment_made', 'refund') NOT NULL DEFAULT 'payment_received',
    `payment_date` DATETIME NOT NULL,
    `amount` DECIMAL(15, 2) NOT NULL,
    `payment_mode` ENUM('cash', 'bank_transfer', 'upi_qr', 'cheque', 'razorpay', 'phonepe', 'paytm', 'cashfree', 'instamojo') NOT NULL DEFAULT 'upi_qr',
    `gateway_order_id` VARCHAR(150) NULL,
    `gateway_transaction_id` VARCHAR(150) NULL,
    `gateway_signature` VARCHAR(255) NULL,
    `gateway_response_json` JSON NULL,
    `status` ENUM('pending', 'Success', 'failed', 'refunded') NOT NULL DEFAULT 'Success',
    `reference_notes` TEXT NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`party_id`) REFERENCES `parties`(`id`),
    FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. ACCOUNTING MANAGEMENT (CHART OF ACCOUNTS, DOUBLE-ENTRY JOURNAL, P&L, BALANCE SHEET)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `accounts` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `account_code` VARCHAR(30) NOT NULL,
    `account_name` VARCHAR(150) NOT NULL,
    `account_type` ENUM('asset', 'liability', 'equity', 'income', 'expense') NOT NULL,
    `account_sub_type` VARCHAR(80) NOT NULL COMMENT 'current_asset, fixed_asset, bank, cash, accounts_receivable, inventory, current_liability, accounts_payable, gst_payable, gst_input_credit, capital, direct_income, indirect_income, cogs, direct_expense, indirect_expense',
    `is_system_account` BOOLEAN NOT NULL DEFAULT FALSE,
    `opening_balance` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `current_balance` DECIMAL(15, 2) NOT NULL DEFAULT 0.00 COMMENT 'Debit positive for Asset/Expense; Credit positive for Liability/Equity/Income',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_business_account_code` (`business_id`, `account_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal_entries` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `entry_number` VARCHAR(50) NOT NULL,
    `entry_date` DATE NOT NULL,
    `source_type` VARCHAR(50) NOT NULL COMMENT 'sales_invoice, purchase_bill, sales_return, payment, manual_journal',
    `source_id` BIGINT UNSIGNED NULL,
    `narration` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `journal_entry_lines` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `journal_entry_id` BIGINT UNSIGNED NOT NULL,
    `account_id` BIGINT UNSIGNED NOT NULL,
    `party_id` BIGINT UNSIGNED NULL,
    `debit` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `credit` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `description` VARCHAR(255) NULL,
    FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`account_id`) REFERENCES `accounts`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 10. GST RETURN FILING ARCHIVE (GSTR-1, GSTR-2, GSTR-3B SNAPSHOTS)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gst_return_filings` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `return_type` ENUM('GSTR-1', 'GSTR-2', 'GSTR-3B') NOT NULL,
    `return_period` VARCHAR(10) NOT NULL COMMENT 'Format MMYYYY e.g. 112026',
    `financial_year` VARCHAR(15) NOT NULL COMMENT 'e.g. 2026-27',
    `status` ENUM('draft', 'generated', 'filed') NOT NULL DEFAULT 'generated',
    `arn_number` VARCHAR(50) NULL,
    `total_taxable_value` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `total_igst` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `total_cgst` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `total_sgst` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `total_cess` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `itc_eligible` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `net_tax_payable` DECIMAL(15, 2) NOT NULL DEFAULT 0.00,
    `payload_json` JSON NOT NULL,
    `filed_at` DATETIME NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 11. MULTI-BRANCH GSTIN MANAGEMENT (MULTIPLE GSTINs & BRANCHES PER BUSINESS)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `business_branches` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NOT NULL,
    `branch_name` VARCHAR(200) NOT NULL,
    `branch_code` VARCHAR(30) NOT NULL,
    `gstin` VARCHAR(20) NOT NULL COMMENT '15-digit Branch/State specific GSTIN',
    `state_name` VARCHAR(100) NOT NULL,
    `state_code` VARCHAR(5) NOT NULL COMMENT '2-digit GST State Code (e.g. 27 MH, 07 DL, 24 GJ, 29 KA)',
    `address_line1` VARCHAR(255) NOT NULL,
    `city` VARCHAR(100) NOT NULL,
    `pincode` VARCHAR(15) NOT NULL,
    `phone` VARCHAR(25) NULL,
    `email` VARCHAR(150) NULL,
    `invoice_prefix` VARCHAR(20) NOT NULL DEFAULT 'INV-',
    `fssai_license` VARCHAR(30) NULL,
    `is_head_office` BOOLEAN NOT NULL DEFAULT FALSE,
    `is_active` BOOLEAN NOT NULL DEFAULT TRUE,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_id`) REFERENCES `businesses`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_business_branch_gstin` (`business_id`, `gstin`, `branch_code`),
    INDEX `idx_branch_gstin` (`gstin`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pivot table mapping Business Users to Allowed Multi-Branch GSTINs
CREATE TABLE IF NOT EXISTS `branch_user` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_branch_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `is_default` BOOLEAN NOT NULL DEFAULT FALSE,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`business_branch_id`) REFERENCES `business_branches`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `uk_branch_user` (`business_branch_id`, `user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add branch_id & granular permissions to users and invoices
ALTER TABLE `users`
    ADD COLUMN `default_branch_id` BIGINT UNSIGNED NULL AFTER `business_id`,
    ADD COLUMN `permissions_json` JSON NULL COMMENT 'Granular module permissions for staff users' AFTER `role`;

ALTER TABLE `invoices`
    ADD COLUMN `branch_id` BIGINT UNSIGNED NULL AFTER `business_id`;

-- -----------------------------------------------------------------------------
-- 12. SUPERADMIN SMTP MAIL CONFIGURATION & OUTBOUND EMAIL LOGS
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `communication_configs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NULL UNIQUE COMMENT 'NULL = SuperAdmin Global SMTP Mail Configuration',
    -- SuperAdmin SMTP / Transactional Mail Configuration
    `mail_mailer` VARCHAR(30) NOT NULL DEFAULT 'smtp' COMMENT 'smtp, ses, postmark, mailgun, sendmail, log',
    `mail_host` VARCHAR(191) NULL DEFAULT 'smtp.gmail.com',
    `mail_port` INT UNSIGNED NOT NULL DEFAULT 587,
    `mail_username` VARCHAR(191) NULL,
    `mail_password` VARCHAR(255) NULL,
    `mail_encryption` VARCHAR(20) NULL DEFAULT 'tls' COMMENT 'tls, ssl, none',
    `mail_from_address` VARCHAR(150) NULL DEFAULT 'care.mondique@gmail.com',
    `mail_from_name` VARCHAR(150) NULL DEFAULT 'TaxKrit GST & License Desk',
    `mail_reply_to_address` VARCHAR(150) NULL DEFAULT 'care.mondique@gmail.com',
    `mail_cc_admin_address` VARCHAR(150) NULL,
    `mail_enabled` BOOLEAN NOT NULL DEFAULT TRUE,
    `mail_send_on_license_issue` BOOLEAN NOT NULL DEFAULT TRUE,
    `mail_send_on_invoice` BOOLEAN NOT NULL DEFAULT TRUE,
    `mail_footer_signature` TEXT NULL,
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `notification_logs` (
    `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `business_id` BIGINT UNSIGNED NULL COMMENT 'NULL = SuperAdmin System / License Email',
    `channel` ENUM('email') NOT NULL DEFAULT 'email',
    `recipient` VARCHAR(150) NOT NULL,
    `template_or_event` VARCHAR(100) NOT NULL,
    `message_payload` TEXT NOT NULL,
    `provider_response` JSON NULL,
    `status` ENUM('sent', 'delivered', 'failed', 'simulated') NOT NULL DEFAULT 'sent',
    `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Allow NULL business_id on payment_gateway_configs so SuperAdmin can manage Global SaaS Payment Gateways
ALTER TABLE `payment_gateway_configs`
    MODIFY COLUMN `business_id` BIGINT UNSIGNED NULL COMMENT 'NULL = SuperAdmin Global SaaS Gateway';

-- -----------------------------------------------------------------------------
-- 13. SEED SUPERADMIN & DEFAULT CONFIG FOR CPANEL PRODUCTION
-- Default SuperAdmin: care.mondique@gmail.com / Adminsuper@123
-- -----------------------------------------------------------------------------
INSERT INTO `users` (`id`, `business_id`, `name`, `email`, `phone`, `password`, `role`, `is_active`, `created_at`, `updated_at`)
VALUES (1, NULL, 'TaxKrit SuperAdmin', 'care.mondique@gmail.com', '9876543210', '$2y$12$6qD4s2GzYp8t1KqW9s5X8eZ8xGZ2C8c3K8P6r6R5g2wS8W0y5jKqH', 'superadmin', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `role` = 'superadmin', `is_active` = 1;

INSERT INTO `communication_configs` (`id`, `business_id`, `mail_mailer`, `mail_host`, `mail_port`, `mail_from_address`, `mail_from_name`, `mail_reply_to_address`, `mail_enabled`, `created_at`, `updated_at`)
VALUES (1, NULL, 'smtp', 'smtp.gmail.com', 587, 'care.mondique@gmail.com', 'TaxKrit GST & License Desk', 'care.mondique@gmail.com', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE `mail_enabled` = 1;


SET FOREIGN_KEY_CHECKS = 1;
