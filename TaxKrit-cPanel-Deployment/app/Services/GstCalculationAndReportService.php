<?php

namespace App\Services;

use App\Models\Business;
use App\Models\GstReturnFiling;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Party;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class GstCalculationAndReportService
{
    /**
     * Official Indian GST State Codes Map
     */
    public const GST_STATES = [
        '01' => 'Jammu & Kashmir', '02' => 'Himachal Pradesh', '03' => 'Punjab',
        '04' => 'Chandigarh', '05' => 'Uttarakhand', '06' => 'Haryana',
        '07' => 'Delhi', '08' => 'Rajasthan', '09' => 'Uttar Pradesh',
        '10' => 'Bihar', '11' => 'Sikkim', '12' => 'Arunachal Pradesh',
        '18' => 'Assam', '19' => 'West Bengal', '20' => 'Jharkhand',
        '21' => 'Odisha', '22' => 'Chhattisgarh', '23' => 'Madhya Pradesh',
        '24' => 'Gujarat', '27' => 'Maharashtra', '29' => 'Karnataka',
        '30' => 'Goa', '32' => 'Kerala', '33' => 'Tamil Nadu',
        '36' => 'Telangana', '37' => 'Andhra Pradesh',
    ];

    /**
     * Calculate line-item and document-level GST split (CGST+SGST vs IGST).
     */
    public function calculateLineTax(
        float $quantity,
        float $unitPrice,
        float $discountPercent,
        float $gstRate,
        float $cessRate,
        bool $isInterState,
        bool $taxInclusive = false
    ): array {
        $gross = round($quantity * $unitPrice, 2);
        $discountAmount = round($gross * ($discountPercent / 100), 2);
        $netAmount = $gross - $discountAmount;

        if ($taxInclusive && $gstRate > 0) {
            $totalRateFactor = 1 + (($gstRate + $cessRate) / 100);
            $taxableValue = round($netAmount / $totalRateFactor, 2);
        } else {
            $taxableValue = round($netAmount, 2);
        }

        if ($isInterState) {
            $cgstRate = 0.00;
            $sgstRate = 0.00;
            $igstRate = $gstRate;
            $cgstAmount = 0.00;
            $sgstAmount = 0.00;
            $igstAmount = round($taxableValue * ($igstRate / 100), 2);
        } else {
            $cgstRate = round($gstRate / 2, 2);
            $sgstRate = round($gstRate / 2, 2);
            $igstRate = 0.00;
            $cgstAmount = round($taxableValue * ($cgstRate / 100), 2);
            $sgstAmount = round($taxableValue * ($sgstRate / 100), 2);
            $igstAmount = 0.00;
        }

        $cessAmount = round($taxableValue * ($cessRate / 100), 2);
        $totalTax = round($cgstAmount + $sgstAmount + $igstAmount + $cessAmount, 2);
        $lineTotal = round($taxableValue + $totalTax, 2);

        return [
            'gross_amount'    => $gross,
            'discount_amount' => $discountAmount,
            'taxable_value'   => $taxableValue,
            'gst_rate'        => $gstRate,
            'cgst_rate'       => $cgstRate,
            'cgst_amount'     => $cgstAmount,
            'sgst_rate'       => $sgstRate,
            'sgst_amount'     => $sgstAmount,
            'igst_rate'       => $igstRate,
            'igst_amount'     => $igstAmount,
            'cess_rate'       => $cessRate,
            'cess_amount'     => $cessAmount,
            'total_tax'       => $totalTax,
            'line_total'      => $lineTotal,
        ];
    }

    /**
     * Determine GST Supply Type (B2B, B2CL, B2CS, EXP, SEZ) per GSTN rules.
     * B2CL applies when unregistered inter-state invoice exceeds Rs. 2,50,000.
     */
    public function classifySupplyType(Party $party, bool $isInterState, float $grandTotal): string
    {
        if ($party->gst_registration_type === 'overseas') {
            return 'EXP';
        }
        if ($party->gst_registration_type === 'sez') {
            return 'SEZ';
        }
        if (!empty($party->gstin) && in_array($party->gst_registration_type, ['registered_regular', 'registered_composition'], true)) {
            return 'B2B';
        }
        if ($isInterState && $grandTotal > 250000) {
            return 'B2CL';
        }
        return 'B2CS';
    }

    /**
     * Generate Complete GSTR-1 Report (Outward Supplies: B2B, B2CL, B2CS, CDNR, HSN Summary)
     */
    public function generateGstr1Report(int $businessId, string $startDate, string $endDate): array
    {
        $salesInvoices = Invoice::with(['party', 'items'])
            ->where('business_id', $businessId)
            ->where('document_type', 'sales_invoice')
            ->where('document_status', '!=', 'cancelled')
            ->whereBetween('document_date', [$startDate, $endDate])
            ->get();

        $salesReturns = Invoice::with(['party', 'items', 'parentInvoice'])
            ->where('business_id', $businessId)
            ->where('document_type', 'sales_return')
            ->where('document_status', '!=', 'cancelled')
            ->whereBetween('document_date', [$startDate, $endDate])
            ->get();

        // 1. Table 4A/4B: B2B Invoices (Registered Buyers with GSTIN)
        $b2b = $salesInvoices->where('gst_supply_type', 'B2B')->map(function (Invoice $inv) {
            return [
                'ctin'           => $inv->party->gstin,
                'party_name'     => $inv->party->name,
                'invoice_number' => $inv->document_number,
                'invoice_date'   => $inv->document_date->format('d-m-Y'),
                'invoice_value'  => (float) $inv->grand_total,
                'pos'            => $inv->place_of_supply_state_code . '-' . $inv->place_of_supply_name,
                'reverse_charge' => $inv->reverse_charge ? 'Y' : 'N',
                'taxable_value'  => (float) $inv->taxable_amount,
                'igst'           => (float) $inv->igst_amount,
                'cgst'           => (float) $inv->cgst_amount,
                'sgst'           => (float) $inv->sgst_amount,
                'cess'           => (float) $inv->cess_amount,
            ];
        })->values();

        // 2. Table 5A: B2C Large (Inter-state unregistered > 2.5L)
        $b2cl = $salesInvoices->where('gst_supply_type', 'B2CL')->map(function (Invoice $inv) {
            return [
                'party_name'     => $inv->party->name,
                'invoice_number' => $inv->document_number,
                'invoice_date'   => $inv->document_date->format('d-m-Y'),
                'invoice_value'  => (float) $inv->grand_total,
                'pos'            => $inv->place_of_supply_state_code . '-' . $inv->place_of_supply_name,
                'taxable_value'  => (float) $inv->taxable_amount,
                'igst'           => (float) $inv->igst_amount,
                'cess'           => (float) $inv->cess_amount,
            ];
        })->values();

        // 3. Table 7: B2C Small (Consolidated by Place of Supply & GST Rate)
        $b2cs = $salesInvoices->where('gst_supply_type', 'B2CS')
            ->groupBy(fn (Invoice $inv) => $inv->place_of_supply_state_code)
            ->map(function (Collection $group, string $posCode) {
                return [
                    'place_of_supply_code' => $posCode,
                    'place_of_supply_name' => $group->first()->place_of_supply_name,
                    'invoice_count'        => $group->count(),
                    'taxable_value'        => round($group->sum('taxable_amount'), 2),
                    'igst'                 => round($group->sum('igst_amount'), 2),
                    'cgst'                 => round($group->sum('cgst_amount'), 2),
                    'sgst'                 => round($group->sum('sgst_amount'), 2),
                    'cess'                 => round($group->sum('cess_amount'), 2),
                    'total_value'          => round($group->sum('grand_total'), 2),
                ];
            })->values();

        // 4. Table 9B: CDNR (Credit Notes / Sales Returns)
        $cdnr = $salesReturns->map(function (Invoice $ret) {
            return [
                'ctin'                 => $ret->party->gstin ?? 'UNREGISTERED',
                'party_name'           => $ret->party->name,
                'note_number'          => $ret->document_number,
                'note_date'            => $ret->document_date->format('d-m-Y'),
                'original_invoice_no'  => $ret->parentInvoice?->document_number ?? $ret->reference_number,
                'note_type'            => 'C', // Credit Note
                'note_value'           => (float) $ret->grand_total,
                'taxable_value'        => (float) $ret->taxable_amount,
                'igst'                 => (float) $ret->igst_amount,
                'cgst'                 => (float) $ret->cgst_amount,
                'sgst'                 => (float) $ret->sgst_amount,
                'cess'                 => (float) $ret->cess_amount,
            ];
        })->values();

        // 5. Table 12: HSN-wise Summary of Outward Supplies
        $invoiceIds = $salesInvoices->pluck('id');
        $hsnSummary = InvoiceItem::whereIn('invoice_id', $invoiceIds)
            ->select(
                'hsn_sac_code',
                'unit_short_name as uqc',
                'gst_rate',
                DB::raw('SUM(quantity) as total_quantity'),
                DB::raw('SUM(taxable_value) as total_taxable_value'),
                DB::raw('SUM(igst_amount) as total_igst'),
                DB::raw('SUM(cgst_amount) as total_cgst'),
                DB::raw('SUM(sgst_amount) as total_sgst'),
                DB::raw('SUM(cess_amount) as total_cess'),
                DB::raw('SUM(line_total) as total_value')
            )
            ->groupBy('hsn_sac_code', 'unit_short_name', 'gst_rate')
            ->get();

        return [
            'return_type' => 'GSTR-1',
            'period'      => ['from' => $startDate, 'to' => $endDate],
            'summary'     => [
                'total_invoices'       => $salesInvoices->count(),
                'gross_taxable_sales'  => round($salesInvoices->sum('taxable_amount'), 2),
                'less_returns_taxable' => round($salesReturns->sum('taxable_amount'), 2),
                'net_taxable_value'    => round($salesInvoices->sum('taxable_amount') - $salesReturns->sum('taxable_amount'), 2),
                'net_igst'             => round($salesInvoices->sum('igst_amount') - $salesReturns->sum('igst_amount'), 2),
                'net_cgst'             => round($salesInvoices->sum('cgst_amount') - $salesReturns->sum('cgst_amount'), 2),
                'net_sgst'             => round($salesInvoices->sum('sgst_amount') - $salesReturns->sum('sgst_amount'), 2),
                'net_cess'             => round($salesInvoices->sum('cess_amount') - $salesReturns->sum('cess_amount'), 2),
                'net_total_tax'        => round($salesInvoices->sum('total_tax_amount') - $salesReturns->sum('total_tax_amount'), 2),
            ],
            'b2b_invoices'  => $b2b,
            'b2cl_invoices' => $b2cl,
            'b2cs_summary'  => $b2cs,
            'credit_notes'  => $cdnr,
            'hsn_summary'   => $hsnSummary,
        ];
    }

    /**
     * Generate Complete GSTR-2 Report (Inward Supplies / Purchases & Input Tax Credit Register)
     */
    public function generateGstr2Report(int $businessId, string $startDate, string $endDate): array
    {
        $purchases = Invoice::with(['party', 'items'])
            ->where('business_id', $businessId)
            ->where('document_type', 'purchase_bill')
            ->where('document_status', '!=', 'cancelled')
            ->whereBetween('document_date', [$startDate, $endDate])
            ->get();

        $b2bPurchases = $purchases->filter(fn (Invoice $p) => !empty($p->party?->gstin))->map(function (Invoice $pur) {
            return [
                'supplier_gstin'      => $pur->party->gstin,
                'supplier_name'       => $pur->party->name,
                'purchase_voucher_no' => $pur->document_number,
                'supplier_invoice_no' => $pur->reference_number ?? $pur->document_number,
                'invoice_date'        => $pur->document_date->format('d-m-Y'),
                'place_of_supply'     => $pur->place_of_supply_state_code . '-' . $pur->place_of_supply_name,
                'reverse_charge'      => $pur->reverse_charge ? 'Y' : 'N',
                'taxable_value'       => (float) $pur->taxable_amount,
                'itc_igst'            => (float) $pur->igst_amount,
                'itc_cgst'            => (float) $pur->cgst_amount,
                'itc_sgst'            => (float) $pur->sgst_amount,
                'itc_cess'            => (float) $pur->cess_amount,
                'total_invoice_value' => (float) $pur->grand_total,
            ];
        })->values();

        $unregisteredPurchases = $purchases->filter(fn (Invoice $p) => empty($p->party?->gstin))->values();

        return [
            'return_type' => 'GSTR-2 (Inward Supplies & ITC Register)',
            'period'      => ['from' => $startDate, 'to' => $endDate],
            'summary'     => [
                'total_purchase_bills'     => $purchases->count(),
                'total_taxable_purchases'  => round($purchases->sum('taxable_amount'), 2),
                'eligible_itc_igst'        => round($purchases->sum('igst_amount'), 2),
                'eligible_itc_cgst'        => round($purchases->sum('cgst_amount'), 2),
                'eligible_itc_sgst'        => round($purchases->sum('sgst_amount'), 2),
                'eligible_itc_cess'        => round($purchases->sum('cess_amount'), 2),
                'total_eligible_itc'       => round($purchases->sum('total_tax_amount'), 2),
            ],
            'b2b_inward_supplies'          => $b2bPurchases,
            'unregistered_inward_supplies' => $unregisteredPurchases,
        ];
    }

    /**
     * Generate Complete GSTR-3B Report (Consolidated Monthly Return, ITC Set-off & Net Tax Payable)
     * Implements official GST Rule 88A Cross-Utilization of Input Tax Credit (IGST -> CGST -> SGST).
     */
    public function generateGstr3bReport(int $businessId, string $startDate, string $endDate): array
    {
        $gstr1 = $this->generateGstr1Report($businessId, $startDate, $endDate);
        $gstr2 = $this->generateGstr2Report($businessId, $startDate, $endDate);

        // Outward Tax Liability (Table 3.1)
        $outIgst = (float) $gstr1['summary']['net_igst'];
        $outCgst = (float) $gstr1['summary']['net_cgst'];
        $outSgst = (float) $gstr1['summary']['net_sgst'];
        $outCess = (float) $gstr1['summary']['net_cess'];

        // Eligible Input Tax Credit (Table 4)
        $itcIgst = (float) $gstr2['summary']['eligible_itc_igst'];
        $itcCgst = (float) $gstr2['summary']['eligible_itc_cgst'];
        $itcSgst = (float) $gstr2['summary']['eligible_itc_sgst'];
        $itcCess = (float) $gstr2['summary']['eligible_itc_cess'];

        // Step 1: Set off IGST Liability using IGST ITC first
        $usedIgstForIgst = min($outIgst, $itcIgst);
        $remOutIgst = $outIgst - $usedIgstForIgst;
        $remItcIgst = $itcIgst - $usedIgstForIgst;

        // Step 2: Use remaining IGST ITC to set off CGST Liability, then SGST Liability (Rule 88A)
        $usedIgstForCgst = min($remItcIgst, $outCgst);
        $remOutCgst = $outCgst - $usedIgstForCgst;
        $remItcIgst -= $usedIgstForCgst;

        $usedIgstForSgst = min($remItcIgst, $outSgst);
        $remOutSgst = $outSgst - $usedIgstForSgst;
        $remItcIgst -= $usedIgstForSgst;

        // Step 3: Set off remaining CGST Liability with CGST ITC, and left over CGST ITC against IGST
        $usedCgstForCgst = min($remOutCgst, $itcCgst);
        $remOutCgst -= $usedCgstForCgst;
        $remItcCgst = $itcCgst - $usedCgstForCgst;

        $usedCgstForIgst = min($remOutIgst, $remItcCgst);
        $remOutIgst -= $usedCgstForIgst;
        $remItcCgst -= $usedCgstForIgst;

        // Step 4: Set off remaining SGST Liability with SGST ITC, and left over SGST ITC against IGST
        $usedSgstForSgst = min($remOutSgst, $itcSgst);
        $remOutSgst -= $usedSgstForSgst;
        $remItcSgst = $itcSgst - $usedSgstForSgst;

        $usedSgstForIgst = min($remOutIgst, $remItcSgst);
        $remOutIgst -= $usedSgstForIgst;
        $remItcSgst -= $usedSgstForSgst;

        // Cess Set-off
        $usedCess = min($outCess, $itcCess);
        $remOutCess = $outCess - $usedCess;

        $netCashPayable = round($remOutIgst + $remOutCgst + $remOutSgst + $remOutCess, 2);

        return [
            'return_type' => 'GSTR-3B',
            'period'      => ['from' => $startDate, 'to' => $endDate],
            'table_3_1_outward_supplies' => [
                'taxable_value' => $gstr1['summary']['net_taxable_value'],
                'igst'          => $outIgst,
                'cgst'          => $outCgst,
                'sgst'          => $outSgst,
                'cess'          => $outCess,
                'total_tax'     => $gstr1['summary']['net_total_tax'],
            ],
            'table_4_eligible_itc' => [
                'igst'      => $itcIgst,
                'cgst'      => $itcCgst,
                'sgst'      => $itcSgst,
                'cess'      => $itcCess,
                'total_itc' => $gstr2['summary']['total_eligible_itc'],
            ],
            'table_6_1_tax_payment_summary' => [
                'cash_payable_igst' => round($remOutIgst, 2),
                'cash_payable_cgst' => round($remOutCgst, 2),
                'cash_payable_sgst' => round($remOutSgst, 2),
                'cash_payable_cess' => round($remOutCess, 2),
                'total_net_cash_tax_payable' => $netCashPayable,
                'carried_forward_itc' => [
                    'igst' => round($remItcIgst, 2),
                    'cgst' => round($remItcCgst, 2),
                    'sgst' => round($remItcSgst, 2),
                ],
            ],
        ];
    }
}
