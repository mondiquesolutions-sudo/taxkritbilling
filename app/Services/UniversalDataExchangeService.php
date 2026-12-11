<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Party;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Universal Data Exchange Service
 * Bi-directional Data Bridge for Clients, Vendors, Sales Invoices & Purchase Bills
 * Formats: Tally XML (ERP 9 / Prime), Microsoft Excel (CSV), JSON & PDF Statements
 */
class UniversalDataExchangeService
{
    /**
     * Export data to requested format
     */
    public function export(Business $business, string $entityType, string $format): array
    {
        return match ($format) {
            'tally' => $this->exportToTallyXml($business, $entityType),
            'json'  => $this->exportToJson($business, $entityType),
            'excel', 'csv' => $this->exportToCsv($business, $entityType),
            default => throw new \InvalidArgumentException("Unsupported export format: {$format}"),
        };
    }

    /**
     * Export to official Tally XML standard format
     */
    protected function exportToTallyXml(Business $business, string $entityType): array
    {
        $xml = new \SimpleXMLElement('<ENVELOPE/>');
        $header = $xml->addChild('HEADER');
        $header->addChild('TALLYREQUEST', 'Import Data');

        $body = $xml->addChild('BODY');
        $importData = $body->addChild('IMPORTDATA');
        $requestData = $importData->addChild('REQUESTDATA');

        $filename = "TaxKrit-Tally-{$entityType}-" . date('Ymd_His') . ".xml";

        if ($entityType === 'clients' || $entityType === 'vendors') {
            $partyType = ($entityType === 'clients') ? 'customer' : 'vendor';
            $tallyParent = ($entityType === 'clients') ? 'Sundry Debtors' : 'Sundry Creditors';

            $parties = Party::where('business_id', $business->id)
                ->where('party_type', $partyType)
                ->get();

            foreach ($parties as $party) {
                $msg = $requestData->addChild('TALLYMESSAGE');
                $msg->addAttribute('xmlns:UDF', 'TallyUDF');
                $ledger = $msg->addChild('LEDGER');
                $ledger->addAttribute('NAME', $party->name);
                $ledger->addAttribute('ACTION', 'Create');

                $ledger->addChild('NAME', htmlspecialchars($party->name));
                $ledger->addChild('PARENT', $tallyParent);
                $ledger->addChild('OPENINGBALANCE', (string) ($party->opening_balance ?? 0));
                $ledger->addChild('ISBILLWISEON', 'Yes');
                $ledger->addChild('PARTYGSTIN', $party->gstin ?: '');
                $ledger->addChild('INCOMETAXNUMBER', $party->pan_number ?: '');
                $ledger->addChild('COUNTRYNAME', 'India');
                $ledger->addChild('STATENAME', $party->state_name ?: $business->state_name);
                $ledger->addChild('PINCODE', $party->pincode ?: '');
                $ledger->addChild('ADDRESS', htmlspecialchars($party->address_line1 ?: ''));
                $ledger->addChild('LEDGERMOBILE', $party->phone ?: '');
            }
        } elseif ($entityType === 'invoices' || $entityType === 'purchases') {
            $docType = ($entityType === 'invoices') ? 'sales_invoice' : 'purchase_bill';
            $voucherType = ($entityType === 'invoices') ? 'Sales' : 'Purchase';

            $invoices = Invoice::where('business_id', $business->id)
                ->where('document_type', $docType)
                ->with(['party', 'items'])
                ->get();

            foreach ($invoices as $inv) {
                $msg = $requestData->addChild('TALLYMESSAGE');
                $msg->addAttribute('xmlns:UDF', 'TallyUDF');
                $vch = $msg->addChild('VOUCHER');
                $vch->addAttribute('VCHTYPE', $voucherType);
                $vch->addAttribute('ACTION', 'Create');

                $vch->addChild('DATE', $inv->document_date ? $inv->document_date->format('Ymd') : date('Ymd'));
                $vch->addChild('VOUCHERTYPENAME', $voucherType);
                $vch->addChild('VOUCHERNUMBER', $inv->document_number);
                $vch->addChild('PARTYLEDGERNAME', htmlspecialchars($inv->party?->name ?: 'Cash Customer'));
                $vch->addChild('PERSISTEDVIEW', 'Accounting Voucher View');
                $vch->addChild('PLACEOFSUPPLY', $inv->place_of_supply_name ?: $business->state_name);

                // Party Ledger Entry
                $ledgerEntry1 = $vch->addChild('ALLLEDGERENTRIES.LIST');
                $ledgerEntry1->addChild('LEDGERNAME', htmlspecialchars($inv->party?->name ?: 'Cash Customer'));
                $ledgerEntry1->addChild('ISDEEMEDPOSITIVE', ($voucherType === 'Sales') ? 'Yes' : 'No');
                $ledgerEntry1->addChild('AMOUNT', (string) ($voucherType === 'Sales' ? -$inv->grand_total : $inv->grand_total));

                // Sales/Purchase Account Ledger Entry
                $salesLedgerName = ($voucherType === 'Sales') ? 'Sales Account - GST' : 'Purchase Account - GST';
                $ledgerEntry2 = $vch->addChild('ALLLEDGERENTRIES.LIST');
                $ledgerEntry2->addChild('LEDGERNAME', $salesLedgerName);
                $ledgerEntry2->addChild('ISDEEMEDPOSITIVE', ($voucherType === 'Sales') ? 'No' : 'Yes');
                $ledgerEntry2->addChild('AMOUNT', (string) ($voucherType === 'Sales' ? $inv->taxable_amount : -$inv->taxable_amount));

                // Tax Ledger Entries (CGST/SGST/IGST)
                if ($inv->is_inter_state && $inv->igst_amount > 0) {
                    $taxEntry = $vch->addChild('ALLLEDGERENTRIES.LIST');
                    $taxEntry->addChild('LEDGERNAME', 'Integrated Tax (IGST)');
                    $taxEntry->addChild('ISDEEMEDPOSITIVE', ($voucherType === 'Sales') ? 'No' : 'Yes');
                    $taxEntry->addChild('AMOUNT', (string) ($voucherType === 'Sales' ? $inv->igst_amount : -$inv->igst_amount));
                } else {
                    if ($inv->cgst_amount > 0) {
                        $taxEntry = $vch->addChild('ALLLEDGERENTRIES.LIST');
                        $taxEntry->addChild('LEDGERNAME', 'Central Tax (CGST)');
                        $taxEntry->addChild('ISDEEMEDPOSITIVE', ($voucherType === 'Sales') ? 'No' : 'Yes');
                        $taxEntry->addChild('AMOUNT', (string) ($voucherType === 'Sales' ? $inv->cgst_amount : -$inv->cgst_amount));
                    }
                    if ($inv->sgst_amount > 0) {
                        $taxEntry = $vch->addChild('ALLLEDGERENTRIES.LIST');
                        $taxEntry->addChild('LEDGERNAME', 'State Tax (SGST)');
                        $taxEntry->addChild('ISDEEMEDPOSITIVE', ($voucherType === 'Sales') ? 'No' : 'Yes');
                        $taxEntry->addChild('AMOUNT', (string) ($voucherType === 'Sales' ? $inv->sgst_amount : -$inv->sgst_amount));
                    }
                }
            }
        }

        // Format XML with clean indentation
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $dom->loadXML($xml->asXML());

        return [
            'content'   => $dom->saveXML(),
            'mime'      => 'application/xml',
            'filename'  => $filename,
        ];
    }

    /**
     * Export data to standard CSV / Excel format
     */
    protected function exportToCsv(Business $business, string $entityType): array
    {
        $output = fopen('php://temp', 'r+');
        $filename = "TaxKrit-Export-{$entityType}-" . date('Ymd_His') . ".csv";

        if ($entityType === 'clients' || $entityType === 'vendors') {
            $partyType = ($entityType === 'clients') ? 'customer' : 'vendor';
            fputcsv($output, ['ID', 'Name', 'Type', 'GSTIN', 'PAN', 'Phone', 'Email', 'Address', 'City', 'State', 'Pincode', 'Opening Balance', 'Receivable', 'Payable']);

            $parties = Party::where('business_id', $business->id)->where('party_type', $partyType)->get();
            foreach ($parties as $p) {
                fputcsv($output, [
                    $p->id, $p->name, $p->party_type, $p->gstin, $p->pan_number, $p->phone, $p->email,
                    $p->address_line1, $p->city, $p->state_name, $p->pincode,
                    $p->opening_balance, $p->current_receivable, $p->current_payable,
                ]);
            }
        } elseif ($entityType === 'invoices' || $entityType === 'purchases') {
            $docType = ($entityType === 'invoices') ? 'sales_invoice' : 'purchase_bill';
            fputcsv($output, [
                'Document No', 'Date', 'Due Date', 'Party Name', 'Party GSTIN', 'Place of Supply',
                'Interstate', 'Subtotal', 'Taxable Value', 'CGST', 'SGST', 'IGST', 'Total Tax', 'Grand Total', 'Paid', 'Balance Due', 'Status'
            ]);

            $invoices = Invoice::where('business_id', $business->id)->where('document_type', $docType)->with('party')->get();
            foreach ($invoices as $inv) {
                fputcsv($output, [
                    $inv->document_number, $inv->document_date?->format('Y-m-d'), $inv->due_date?->format('Y-m-d'),
                    $inv->party?->name, $inv->party?->gstin, $inv->place_of_supply_name,
                    $inv->is_inter_state ? 'YES' : 'NO', $inv->subtotal_amount, $inv->taxable_amount,
                    $inv->cgst_amount, $inv->sgst_amount, $inv->igst_amount, $inv->total_tax_amount,
                    $inv->grand_total, $inv->paid_amount, $inv->balance_due, $inv->document_status,
                ]);
            }
        }

        rewind($output);
        $content = stream_get_contents($output);
        fclose($output);

        return [
            'content'  => $content,
            'mime'     => 'text/csv',
            'filename' => $filename,
        ];
    }

    /**
     * Export data to structured JSON
     */
    protected function exportToJson(Business $business, string $entityType): array
    {
        $filename = "TaxKrit-Export-{$entityType}-" . date('Ymd_His') . ".json";

        if ($entityType === 'clients' || $entityType === 'vendors') {
            $partyType = ($entityType === 'clients') ? 'customer' : 'vendor';
            $data = Party::where('business_id', $business->id)->where('party_type', $partyType)->get();
        } else {
            $docType = ($entityType === 'invoices') ? 'sales_invoice' : 'purchase_bill';
            $data = Invoice::where('business_id', $business->id)->where('document_type', $docType)->with(['party', 'items'])->get();
        }

        return [
            'content'  => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'mime'     => 'application/json',
            'filename' => $filename,
        ];
    }

    /**
     * Import / Upload data from CSV, Excel or JSON into local ERP schema
     */
    public function import(Business $business, string $entityType, UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $filePath = $file->getRealPath();

        $imported = 0;
        $errors = [];

        DB::beginTransaction();
        try {
            if ($extension === 'json') {
                $jsonContent = file_get_contents($filePath);
                $records = json_decode($jsonContent, true);
                if (!is_array($records)) {
                    throw new \Exception("Invalid JSON format.");
                }

                foreach ($records as $row) {
                    $this->importSingleRow($business, $entityType, $row);
                    $imported++;
                }
            } else {
                // CSV / Excel CSV processing
                if (($handle = fopen($filePath, 'r')) !== false) {
                    $headers = fgetcsv($handle, 2000, ',');
                    if (!$headers) {
                        throw new \Exception("Empty CSV file.");
                    }

                    // Normalize header keys
                    $cleanHeaders = array_map(fn($h) => strtolower(trim(str_replace([' ', '_', '-'], '', $h))), $headers);

                    while (($data = fgetcsv($handle, 2000, ',')) !== false) {
                        if (count($data) !== count($headers)) continue;
                        $row = array_combine($cleanHeaders, $data);
                        $this->importSingleRow($business, $entityType, $row);
                        $imported++;
                    }
                    fclose($handle);
                }
            }

            DB::commit();
            return [
                'success'  => true,
                'imported' => $imported,
                'message'  => "Successfully imported {$imported} {$entityType} into local ERP database.",
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Data import error: " . $e->getMessage());
            return [
                'success' => false,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Map and insert a single record into local database schema
     */
    protected function importSingleRow(Business $business, string $entityType, array $row): void
    {
        if ($entityType === 'clients' || $entityType === 'vendors') {
            $name = $row['name'] ?? ($row['partyname'] ?? null);
            if (!$name) return;

            $partyType = ($entityType === 'clients') ? 'customer' : 'vendor';
            $gstin = strtoupper(trim($row['gstin'] ?? ''));

            Party::updateOrCreate(
                [
                    'business_id' => $business->id,
                    'name'        => $name,
                ],
                [
                    'party_type'         => $partyType,
                    'gstin'              => $gstin ?: null,
                    'pan_number'         => $row['pan'] ?? ($row['pannumber'] ?? (strlen($gstin) === 15 ? substr($gstin, 2, 10) : null)),
                    'phone'              => $row['phone'] ?? ($row['mobile'] ?? null),
                    'email'              => $row['email'] ?? null,
                    'address_line1'      => $row['address'] ?? ($row['addressline1'] ?? 'Business Address'),
                    'city'               => $row['city'] ?? $business->city,
                    'state_name'         => $row['state'] ?? ($row['statename'] ?? $business->state_name),
                    'state_code'         => $row['statecode'] ?? (strlen($gstin) === 15 ? substr($gstin, 0, 2) : $business->state_code),
                    'pincode'            => $row['pincode'] ?? $business->pincode,
                    'opening_balance'    => (float) ($row['openingbalance'] ?? 0),
                    'current_receivable' => (float) ($row['receivable'] ?? 0),
                    'current_payable'    => (float) ($row['payable'] ?? 0),
                    'is_active'          => true,
                ]
            );
        } elseif ($entityType === 'invoices' || $entityType === 'purchases') {
            $docNo = $row['documentno'] ?? ($row['invoiceno'] ?? ($row['documentnumber'] ?? null));
            if (!$docNo) return;

            $docType = ($entityType === 'invoices') ? 'sales_invoice' : 'purchase_bill';
            $partyName = $row['partyname'] ?? ($row['party'] ?? 'Direct Customer');

            // Find or create Party
            $party = Party::firstOrCreate(
                ['business_id' => $business->id, 'name' => $partyName],
                [
                    'party_type'    => ($docType === 'sales_invoice') ? 'customer' : 'vendor',
                    'gstin'         => $row['partygstin'] ?? ($row['gstin'] ?? null),
                    'address_line1' => 'Standard Office',
                    'state_name'    => $business->state_name,
                    'state_code'    => $business->state_code,
                    'is_active'     => true,
                ]
            );

            $grandTotal = (float) ($row['grandtotal'] ?? ($row['total'] ?? 0));
            $taxable    = (float) ($row['taxablevalue'] ?? ($row['taxable'] ?? round($grandTotal / 1.18, 2)));
            $tax        = round($grandTotal - $taxable, 2);

            $invoice = Invoice::updateOrCreate(
                [
                    'business_id'     => $business->id,
                    'document_number' => $docNo,
                ],
                [
                    'party_id'                   => $party->id,
                    'document_type'              => $docType,
                    'document_date'              => isset($row['date']) ? Carbon::parse($row['date']) : Carbon::today(),
                    'due_date'                   => isset($row['duedate']) ? Carbon::parse($row['duedate']) : Carbon::today()->addDays(15),
                    'place_of_supply_name'       => $business->state_name,
                    'place_of_supply_state_code' => $business->state_code,
                    'is_inter_state'             => false,
                    'subtotal_amount'            => $taxable,
                    'taxable_amount'             => $taxable,
                    'cgst_amount'                => round($tax / 2, 2),
                    'sgst_amount'                => round($tax / 2, 2),
                    'igst_amount'                => 0,
                    'total_tax_amount'           => $tax,
                    'grand_total'                => $grandTotal,
                    'paid_amount'                => (float) ($row['paid'] ?? $grandTotal),
                    'balance_due'                => (float) ($row['balancedue'] ?? 0),
                    'payment_status'             => ((float) ($row['balancedue'] ?? 0) <= 0) ? 'paid' : 'unpaid',
                    'document_status'            => 'issued',
                    'notes'                      => 'Imported from external billing software.',
                ]
            );

            // Ensure at least one line item exists
            if ($invoice->items()->count() === 0) {
                InvoiceItem::create([
                    'invoice_id'            => $invoice->id,
                    'item_name'             => ($docType === 'sales_invoice') ? 'Taxable Goods / Services' : 'Purchased Supplies',
                    'hsn_sac_code'          => '998313',
                    'quantity'              => 1.000,
                    'unit_price'            => $taxable,
                    'taxable_value'         => $taxable,
                    'gst_rate'              => 18.00,
                    'cgst_rate'             => 9.00,
                    'cgst_amount'           => round($tax / 2, 2),
                    'sgst_rate'             => 9.00,
                    'sgst_amount'           => round($tax / 2, 2),
                    'igst_rate'             => 0.00,
                    'igst_amount'           => 0.00,
                    'line_total'            => $grandTotal,
                ]);
            }
        }
    }
}
