@extends('layouts.app')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
    {{-- Header --}}
    <div class="mb-8 flex flex-col md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-black text-slate-900 flex items-center gap-3">
                <span class="p-2 bg-indigo-600 text-white rounded-xl shadow-md">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                </span>
                Universal Billing Data Exchange & Tally Bridge
            </h1>
            <p class="mt-1 text-sm text-slate-600">
                Seamlessly import and export Clients, Vendors, Sales Invoices, and Purchase Bills between TaxKrit, Tally ERP 9 / Prime, Excel, and JSON.
            </p>
        </div>
        <div class="mt-4 md:mt-0 flex items-center gap-2">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                <span class="w-2 h-2 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span> Tally XML v9.0 Ready
            </span>
        </div>
    </div>

    @if(session('success'))
        <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg>
            <span class="font-medium text-sm">{{ session('success') }}</span>
        </div>
    @endif

    @if(session('error'))
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 flex items-center gap-3">
            <svg class="w-5 h-5 text-red-600" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path></svg>
            <span class="font-medium text-sm">{{ session('error') }}</span>
        </div>
    @endif

    {{-- Tabs Grid --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

        {{-- 1. EXPORT TO OTHER BILLING SOFTWARE & TALLY --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Export to Other Software & Tally</h2>
                    <p class="text-xs text-slate-500">Download formatted files ready for 1-click import into Tally or Excel</p>
                </div>
                <span class="px-2.5 py-1 bg-indigo-100 text-indigo-700 text-xs font-bold rounded-lg uppercase">Export Hub</span>
            </div>

            <div class="p-6 space-y-4">
                {{-- Export: Clients --}}
                <div class="p-4 rounded-xl border border-slate-100 hover:border-indigo-200 bg-slate-50/50 hover:bg-indigo-50/20 transition-all flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800 text-sm">Clients / Customers (Sundry Debtors)</div>
                        <div class="text-xs text-slate-500">Party ledgers, GSTIN, PAN, addresses, balances</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('exchange.export', ['entityType' => 'clients', 'format' => 'tally']) }}" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg text-xs font-bold hover:bg-indigo-700 shadow-sm transition">Tally XML</a>
                        <a href="{{ route('exchange.export', ['entityType' => 'clients', 'format' => 'excel']) }}" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700 shadow-sm transition">Excel / CSV</a>
                        <a href="{{ route('exchange.export', ['entityType' => 'clients', 'format' => 'json']) }}" class="px-3 py-1.5 bg-slate-700 text-white rounded-lg text-xs font-bold hover:bg-slate-800 shadow-sm transition">JSON</a>
                    </div>
                </div>

                {{-- Export: Vendors --}}
                <div class="p-4 rounded-xl border border-slate-100 hover:border-indigo-200 bg-slate-50/50 hover:bg-indigo-50/20 transition-all flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800 text-sm">Vendors / Suppliers (Sundry Creditors)</div>
                        <div class="text-xs text-slate-500">Supplier ledgers, GSTIN, state code, payables</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('exchange.export', ['entityType' => 'vendors', 'format' => 'tally']) }}" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg text-xs font-bold hover:bg-indigo-700 shadow-sm transition">Tally XML</a>
                        <a href="{{ route('exchange.export', ['entityType' => 'vendors', 'format' => 'excel']) }}" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700 shadow-sm transition">Excel / CSV</a>
                        <a href="{{ route('exchange.export', ['entityType' => 'vendors', 'format' => 'json']) }}" class="px-3 py-1.5 bg-slate-700 text-white rounded-lg text-xs font-bold hover:bg-slate-800 shadow-sm transition">JSON</a>
                    </div>
                </div>

                {{-- Export: Sales Invoices --}}
                <div class="p-4 rounded-xl border border-slate-100 hover:border-indigo-200 bg-slate-50/50 hover:bg-indigo-50/20 transition-all flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800 text-sm">Sales Invoices (Voucher Type: Sales)</div>
                        <div class="text-xs text-slate-500">B2B & B2C tax vouchers, item totals, tax breakdown</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('exchange.export', ['entityType' => 'invoices', 'format' => 'tally']) }}" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg text-xs font-bold hover:bg-indigo-700 shadow-sm transition">Tally XML</a>
                        <a href="{{ route('exchange.export', ['entityType' => 'invoices', 'format' => 'excel']) }}" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700 shadow-sm transition">Excel / CSV</a>
                        <a href="{{ route('exchange.export', ['entityType' => 'invoices', 'format' => 'json']) }}" class="px-3 py-1.5 bg-slate-700 text-white rounded-lg text-xs font-bold hover:bg-slate-800 shadow-sm transition">JSON</a>
                    </div>
                </div>

                {{-- Export: Purchase Bills --}}
                <div class="p-4 rounded-xl border border-slate-100 hover:border-indigo-200 bg-slate-50/50 hover:bg-indigo-50/20 transition-all flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div>
                        <div class="font-bold text-slate-800 text-sm">Purchase Bills (Voucher Type: Purchase)</div>
                        <div class="text-xs text-slate-500">Vendor purchase bills, input tax credit (ITC) entries</div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('exchange.export', ['entityType' => 'purchases', 'format' => 'tally']) }}" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg text-xs font-bold hover:bg-indigo-700 shadow-sm transition">Tally XML</a>
                        <a href="{{ route('exchange.export', ['entityType' => 'purchases', 'format' => 'excel']) }}" class="px-3 py-1.5 bg-emerald-600 text-white rounded-lg text-xs font-bold hover:bg-emerald-700 shadow-sm transition">Excel / CSV</a>
                        <a href="{{ route('exchange.export', ['entityType' => 'purchases', 'format' => 'json']) }}" class="px-3 py-1.5 bg-slate-700 text-white rounded-lg text-xs font-bold hover:bg-slate-800 shadow-sm transition">JSON</a>
                    </div>
                </div>
            </div>
        </div>

        {{-- 2. UPLOAD & IMPORT FROM OTHER SOFTWARE INTO TAXKRIT --}}
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Upload & Import External Reports</h2>
                    <p class="text-xs text-slate-500">Upload CSV, Excel, JSON or Tally XML files from your legacy software</p>
                </div>
                <span class="px-2.5 py-1 bg-emerald-100 text-emerald-700 text-xs font-bold rounded-lg uppercase">Import Desk</span>
            </div>

            <div class="p-6">
                <form action="{{ route('exchange.import') }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Select Data Category</label>
                        <select name="entity_type" required class="w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 bg-white">
                            <option value="clients">Clients / Customers (Sundry Debtors)</option>
                            <option value="vendors">Vendors / Suppliers (Sundry Creditors)</option>
                            <option value="invoices">Sales Invoices & Billing Records</option>
                            <option value="purchases">Purchase Bills & Expenses</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-700 mb-1">Upload Data File (.csv, .json, .xml)</label>
                        <div class="border-2 border-dashed border-slate-300 rounded-2xl p-6 text-center hover:border-indigo-400 bg-slate-50/50 transition">
                            <svg class="mx-auto h-12 w-12 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                            <div class="mt-2 flex text-sm text-slate-600 justify-center">
                                <label class="relative cursor-pointer bg-white rounded-md font-bold text-indigo-600 hover:text-indigo-500 focus-within:outline-none">
                                    <span>Choose a file</span>
                                    <input type="file" name="file" required class="sr-only">
                                </label>
                                <p class="pl-1">or drag and drop here</p>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">Excel CSV, JSON or Tally XML up to 20MB</p>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="w-full py-3 bg-indigo-600 text-white rounded-xl font-bold text-sm hover:bg-indigo-700 shadow-md transition flex items-center justify-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                            Start Automated Import & Local Mapping
                        </button>
                    </div>
                </form>

                <div class="mt-6 p-4 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                    <span class="font-bold">Pro-tip for Tally Users:</span> In Tally Prime, go to <em>Display More Reports &rarr; Day Book &rarr; Export (Alt+E) &rarr; XML format</em>, then upload that XML file here directly!
                </div>
            </div>
        </div>

    </div>
</div>
@endsection
