<?php

namespace App\Http\Controllers;

use App\Models\GstReturnFiling;
use App\Services\AccountingAndReportService;
use App\Services\GstCalculationAndReportService;
use App\Services\ReportExportService;
use Illuminate\Http\Request;

class GstAndAccountingReportController extends Controller
{
    public function __construct(
        protected GstCalculationAndReportService $gstService,
        protected AccountingAndReportService $accountingService,
        protected ReportExportService $exportService
    ) {}

    /**
     * GST Center: GSTR-1, GSTR-2, GSTR-3B Reports, ITC Calculation & JSON Return Download
     */
    public function gstCenter(Request $request)
    {
        $business = $request->user()->business;
        $startDate = $request->query('start_date', now()->startOfMonth()->toDateString());
        $endDate = $request->query('end_date', now()->endOfMonth()->toDateString());

        $gstr1 = $this->gstService->generateGstr1Report($business->id, $startDate, $endDate);
        $gstr2 = $this->gstService->generateGstr2Report($business->id, $startDate, $endDate);
        $gstr3b = $this->gstService->generateGstr3bReport($business->id, $startDate, $endDate);
        $filings = GstReturnFiling::where('business_id', $business->id)->latest()->get();

        $export = strtolower((string) $request->query('export'));
        $returnType = strtoupper($request->query('return_type', 'ALL'));

        // 1. Export in PDF Format
        if ($export === 'pdf') {
            return $this->exportService->exportGstPdf($business, $startDate, $endDate, $returnType, $gstr1, $gstr2, $gstr3b);
        }

        // 2. Export in Excel / XLS Spreadsheet Format
        if ($export === 'excel' || $export === 'xls') {
            return $this->exportService->exportGstExcel($business, $startDate, $endDate, $returnType, $gstr1, $gstr2, $gstr3b);
        }

        // 3. Download as .json file attachment for GST Offline Utility / Business User Archive
        if ($export === 'json') {
            $reportType = strtoupper($request->query('return_type', 'ALL'));
            $payload = [
                'gstin'          => $business->gstin,
                'legal_name'     => $business->business_name,
                'fp'             => date('mY', strtotime($startDate)),
                'period'         => ['start_date' => $startDate, 'end_date' => $endDate],
                'exported_at'    => now()->toIso8601String(),
                'return_type'    => $reportType,
            ];

            if ($reportType === 'GSTR-1') {
                $payload['gstr1'] = $gstr1;
            } elseif ($reportType === 'GSTR-2') {
                $payload['gstr2'] = $gstr2;
            } elseif ($reportType === 'GSTR-3B') {
                $payload['gstr3b'] = $gstr3b;
            } else {
                $payload['gstr1']   = $gstr1;
                $payload['gstr2']   = $gstr2;
                $payload['gstr3b']  = $gstr3b;
                $payload['filings'] = $filings;
            }

            $filename = 'GST_' . str_replace('-', '', $reportType) . '_' . ($business->gstin ?: 'BUSINESS') . '_' . $startDate . '_to_' . $endDate . '.json';

            return response()->streamDownload(function () use ($payload) {
                echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }, $filename, [
                'Content-Type' => 'application/json; charset=UTF-8',
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status'  => 'success',
                'gstin'   => $business->gstin,
                'period'  => ['start_date' => $startDate, 'end_date' => $endDate],
                'gstr1'   => $gstr1,
                'gstr2'   => $gstr2,
                'gstr3b'  => $gstr3b,
                'filings' => $filings,
            ]);
        }

        return view('reports.gst-center', compact('business', 'startDate', 'endDate', 'gstr1', 'gstr2', 'gstr3b', 'filings'));
    }

    /**
     * Save/File a GSTR-1, GSTR-2, or GSTR-3B Return Snapshot with ARN
     */
    public function fileGstReturn(Request $request)
    {
        $business = $request->user()->business;

        $validated = $request->validate([
            'return_type'    => 'required|in:GSTR-1,GSTR-2,GSTR-3B',
            'return_period'  => 'required|string|max:10',
            'financial_year' => 'required|string|max:15',
            'start_date'     => 'required|date',
            'end_date'       => 'required|date',
            'arn_number'     => 'nullable|string|max:50',
        ]);

        $gstr3b = $this->gstService->generateGstr3bReport($business->id, $validated['start_date'], $validated['end_date']);
        $outward = $gstr3b['table_3_1_outward_supplies'];
        $itc = $gstr3b['table_4_eligible_itc'];
        $payment = $gstr3b['table_6_1_tax_payment_summary'];

        $filing = GstReturnFiling::create([
            'business_id'         => $business->id,
            'return_type'         => $validated['return_type'],
            'return_period'       => $validated['return_period'],
            'financial_year'      => $validated['financial_year'],
            'status'              => !empty($validated['arn_number']) ? 'filed' : 'generated',
            'arn_number'          => $validated['arn_number'] ?? ('AA' . $business->state_code . date('mY') . rand(1000000, 9999999)),
            'total_taxable_value' => $outward['taxable_value'],
            'total_igst'          => $outward['igst'],
            'total_cgst'          => $outward['cgst'],
            'total_sgst'          => $outward['sgst'],
            'total_cess'          => $outward['cess'],
            'itc_eligible'        => $itc['total_itc'],
            'net_tax_payable'     => $payment['total_net_cash_tax_payable'],
            'payload_json'        => $gstr3b,
            'filed_at'            => now(),
        ]);

        return $request->expectsJson()
            ? response()->json(['status' => 'success', 'filing' => $filing], 201)
            : back()->with('success', "{$filing->return_type} for period {$filing->return_period} filed! ARN: {$filing->arn_number}");
    }

    /**
     * Accounting & Financial Reports Hub:
     * Profit & Loss, Balance Sheet, Sales Report, Purchase Report, Item-Wise Profitability Report
     */
    public function accountingReports(Request $request)
    {
        $business = $request->user()->business;
        $startDate = $request->query('start_date', now()->startOfYear()->toDateString());
        $endDate = $request->query('end_date', now()->toDateString());

        $profitAndLoss = $this->accountingService->getProfitAndLossReport($business->id, $startDate, $endDate);
        $balanceSheet = $this->accountingService->getBalanceSheetReport($business->id, $endDate);
        $itemWiseReport = $this->accountingService->getItemWiseReport($business->id, $startDate, $endDate);
        $salesReport = $this->accountingService->getRegisterReport($business->id, 'sales_invoice', $startDate, $endDate);
        $purchaseReport = $this->accountingService->getRegisterReport($business->id, 'purchase_bill', $startDate, $endDate);

        $export = strtolower((string) $request->query('export'));
        $reportType = strtolower((string) $request->query('report_type', $request->query('report', 'all')));

        // 1. Export in PDF Format
        if ($export === 'pdf') {
            return $this->exportService->exportFinancialPdf(
                $business,
                $startDate,
                $endDate,
                $reportType,
                $profitAndLoss,
                $balanceSheet,
                $itemWiseReport,
                $salesReport,
                $purchaseReport
            );
        }

        // 2. Export in Excel / XLS Format
        if ($export === 'excel' || $export === 'xls') {
            return $this->exportService->exportFinancialExcel(
                $business,
                $startDate,
                $endDate,
                $reportType,
                $profitAndLoss,
                $balanceSheet,
                $itemWiseReport,
                $salesReport,
                $purchaseReport
            );
        }

        if ($request->expectsJson()) {
            return response()->json([
                'status'          => 'success',
                'period'          => ['start_date' => $startDate, 'end_date' => $endDate],
                'profit_and_loss' => $profitAndLoss,
                'balance_sheet'   => $balanceSheet,
                'item_wise_report'=> $itemWiseReport,
                'sales_report'    => $salesReport,
                'purchase_report' => $purchaseReport,
            ]);
        }

        return view('reports.accounting', compact(
            'business',
            'startDate',
            'endDate',
            'profitAndLoss',
            'balanceSheet',
            'itemWiseReport',
            'salesReport',
            'purchaseReport'
        ));
    }
}
