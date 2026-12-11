<?php

namespace App\Services;
namespace App\Http\Controllers;

use App\Models\Business;
use App\Services\UniversalDataExchangeService;
use Illuminate\Http\Request;

class DataExchangeController extends Controller
{
    public function __construct(
        protected UniversalDataExchangeService $exchangeService
    ) {}

    /**
     * Show Data Exchange & Migration Hub
     */
    public function index(Request $request)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');
        return view('exchange.index', compact('business'));
    }

    /**
     * Export Clients, Vendors, Invoices, Purchase Bills to Tally XML, Excel CSV, or JSON
     */
    public function export(Request $request, string $entityType, string $format)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $validEntities = ['clients', 'vendors', 'invoices', 'purchases'];
        $validFormats  = ['tally', 'excel', 'csv', 'json'];

        if (!in_array($entityType, $validEntities, true) || !in_array($format, $validFormats, true)) {
            abort(404, 'Invalid entity or format specified.');
        }

        $result = $this->exchangeService->export($business, $entityType, $format);

        return response($result['content'], 200, [
            'Content-Type'        => $result['mime'],
            'Content-Disposition' => "attachment; filename=\"{$result['filename']}\"",
        ]);
    }

    /**
     * Import / Upload external data into TaxKrit local database
     */
    public function import(Request $request)
    {
        $business = $request->user()->getOrResolveBusiness();
        abort_if(!$business, 403, 'No authorized business account linked.');

        $request->validate([
            'entity_type' => 'required|in:clients,vendors,invoices,purchases',
            'file'        => 'required|file|mimes:csv,txt,json,xml|max:20480',
        ]);

        $result = $this->exchangeService->import(
            $business,
            $request->input('entity_type'),
            $request->file('file')
        );

        if (!$result['success']) {
            return back()->with('error', 'Import failed: ' . ($result['error'] ?? 'Unknown error occurred.'));
        }

        return back()->with('success', $result['message']);
    }
}
