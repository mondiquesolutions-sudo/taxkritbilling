<?php

namespace App\Services;

use App\Models\Business;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    // =========================================================================
    // 1. GST REPORT EXPORTS (PDF & EXCEL)
    // =========================================================================

    public function exportGstPdf(
        Business $business,
        string $startDate,
        string $endDate,
        string $returnType,
        array $gstr1,
        array $gstr2,
        array $gstr3b
    ) {
        $pdf = Pdf::loadView('reports.pdf.gst-report', compact(
            'business',
            'startDate',
            'endDate',
            'returnType',
            'gstr1',
            'gstr2',
            'gstr3b'
        ))->setPaper('a4', 'landscape')
          ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $filename = 'GST_Report_' . str_replace(['-', ' '], '_', $returnType) . '_' . ($business->gstin ?: 'BUSINESS') . '_' . $startDate . '_to_' . $endDate . '.pdf';

        return $pdf->download($filename);
    }

    public function exportGstExcel(
        Business $business,
        string $startDate,
        string $endDate,
        string $returnType,
        array $gstr1,
        array $gstr2,
        array $gstr3b
    ): StreamedResponse {
        $filename = 'GST_Report_' . str_replace(['-', ' '], '_', $returnType) . '_' . ($business->gstin ?: 'BUSINESS') . '_' . $startDate . '_to_' . $endDate . '.xls';

        $html = view('reports.excel.gst-report', compact(
            'business',
            'startDate',
            'endDate',
            'returnType',
            'gstr1',
            'gstr2',
            'gstr3b'
        ))->render();

        return response()->streamDownload(function () use ($html) {
            echo "\xEF\xBB\xBF"; // UTF-8 BOM for Microsoft Excel
            echo $html;
        }, $filename, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0, no-cache, must-revalidate, proxy-revalidate',
        ]);
    }

    // =========================================================================
    // 2. ACCOUNTING & FINANCIAL STATEMENTS EXPORTS (PDF & EXCEL)
    // =========================================================================

    public function exportFinancialPdf(
        Business $business,
        string $startDate,
        string $endDate,
        string $reportType,
        array $pnl,
        array $bs,
        array $itemwise,
        array $sales,
        array $purchase
    ) {
        $orientation = in_array($reportType, ['sales', 'purchase', 'itemwise', 'all'], true) ? 'landscape' : 'portrait';

        $pdf = Pdf::loadView('reports.pdf.financial-report', compact(
            'business',
            'startDate',
            'endDate',
            'reportType',
            'pnl',
            'bs',
            'itemwise',
            'sales',
            'purchase'
        ))->setPaper('a4', $orientation)
          ->setOption(['isRemoteEnabled' => true, 'isHtml5ParserEnabled' => true]);

        $filename = 'Financial_' . strtoupper($reportType) . '_' . preg_replace('/[^A-Za-z0-9]/', '_', $business->business_name) . '_' . $startDate . '_to_' . $endDate . '.pdf';

        return $pdf->download($filename);
    }

    public function exportFinancialExcel(
        Business $business,
        string $startDate,
        string $endDate,
        string $reportType,
        array $pnl,
        array $bs,
        array $itemwise,
        array $sales,
        array $purchase
    ): StreamedResponse {
        $filename = 'Financial_' . strtoupper($reportType) . '_' . preg_replace('/[^A-Za-z0-9]/', '_', $business->business_name) . '_' . $startDate . '_to_' . $endDate . '.xls';

        $html = view('reports.excel.financial-report', compact(
            'business',
            'startDate',
            'endDate',
            'reportType',
            'pnl',
            'bs',
            'itemwise',
            'sales',
            'purchase'
        ))->render();

        return response()->streamDownload(function () use ($html) {
            echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
            echo $html;
        }, $filename, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Cache-Control'       => 'max-age=0, no-cache, must-revalidate, proxy-revalidate',
        ]);
    }
}
