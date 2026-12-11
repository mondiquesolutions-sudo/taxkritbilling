@extends('ca.layout')

@section('title', 'CA Settings & AI Engine Configuration | TaxKrit CA Portal')

@section('content')
<div class="space-y-6 max-w-4xl mx-auto">

    <!-- Header -->
    <div class="pb-4 border-b border-slate-800">
        <h1 class="text-xl sm:text-2xl font-black text-white tracking-tight flex items-center">
            <i class="fa-solid fa-gear text-teal-400 mr-2.5 text-lg"></i> Practice Settings & AI Engine Configuration
        </h1>
        <p class="text-xs text-slate-400 mt-1">Manage your CA firm credentials, audit preferences, and optional AI model API keys.</p>
    </div>

    <form action="{{ route('ca.settings.update') }}" method="POST" class="space-y-6">
        @csrf

        <!-- Card 1: CA Firm & Practitioner Information -->
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
            <div class="pb-4 border-b border-slate-800 mb-5">
                <h2 class="text-base font-bold text-white flex items-center">
                    <i class="fa-solid fa-id-card text-teal-400 mr-2"></i> Chartered Accountant & Firm Credentials
                </h2>
                <p class="text-xs text-slate-400">These details appear on generated client audit notes and compliance reports.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Practicing CA / Partner Name *</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2.5 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">CA Firm / Partnership Legal Name *</label>
                    <input type="text" name="ca_firm_name" value="{{ old('ca_firm_name', $user->permissions_json['ca_firm_name'] ?? $business->business_name ?? '') }}" required
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2.5 text-xs text-white">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">ICAI Membership Number / FRN</label>
                    <input type="text" name="icai_reg_no" value="{{ old('icai_reg_no', $user->permissions_json['icai_reg_no'] ?? '') }}" placeholder="e.g. 512345 / 123456N"
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2.5 text-xs text-white uppercase font-mono">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Official Mobile / WhatsApp Number *</label>
                    <input type="text" name="phone" value="{{ old('phone', $user->phone) }}" required
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl px-3.5 py-2.5 text-xs text-white">
                </div>

                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-300 mb-1.5">Registered Email Address (Login ID)</label>
                    <input type="email" readonly value="{{ $user->email }}"
                        class="w-full bg-[#0b0f19]/60 border border-slate-800 rounded-xl px-3.5 py-2.5 text-xs text-slate-500 cursor-not-allowed">
                    <p class="text-[10px] text-slate-500 mt-1">To change login email, please contact SuperAdmin support.</p>
                </div>
            </div>
        </div>

        <!-- Card 2: AI Engine & API Key Configuration -->
        <div class="bg-[#111827] border border-slate-800 rounded-2xl p-6 sm:p-8 shadow-xl">
            <div class="pb-4 border-b border-slate-800 mb-5">
                <h2 class="text-base font-bold text-white flex items-center">
                    <i class="fa-solid fa-microchip text-teal-400 mr-2"></i> AI Document Analyser Engine
                </h2>
                <p class="text-xs text-slate-400">Configure dual-engine settings: Local Indian Tax Rule Engine + Google Gemini AI.</p>
            </div>

            <!-- Notice on Free Local Engine -->
            <div class="p-4 rounded-xl bg-teal-500/10 border border-teal-500/30 text-xs mb-5 flex items-start space-x-3">
                <i class="fa-solid fa-circle-check text-teal-400 text-base mt-0.5 shrink-0"></i>
                <div class="text-slate-300">
                    <strong class="text-white">Zero Mandatory Cost Local Engine:</strong> The built-in Indian Tax Rule Parser automatically extracts GSTINs, checks arithmetic equations (`Taxable + Taxes == Total`), validates Inter-State Place of Supply, and determines ITC eligibility without requiring any third-party API key.
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <label class="block text-xs font-semibold text-slate-300">
                        Optional: Google Gemini API Key (For Multimodal Deep Audit & Natural Language Reasoning)
                    </label>
                    <a href="https://aistudio.google.com/app/apikey" target="_blank" class="text-[11px] text-teal-400 hover:text-teal-300 flex items-center">
                        <span>Get Free Key at Google AI Studio</span>
                        <i class="fa-solid fa-arrow-up-right-from-square ml-1 text-[10px]"></i>
                    </a>
                </div>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3.5 text-slate-500 pointer-events-none">
                        <i class="fa-solid fa-key text-xs"></i>
                    </span>
                    <input type="password" name="gemini_api_key" value="{{ old('gemini_api_key', $user->permissions_json['ca_ai_settings']['gemini_api_key'] ?? '') }}"
                        placeholder="AIzaSy..."
                        class="w-full bg-[#0b0f19] border border-slate-700 focus:border-teal-500 rounded-xl pl-9 pr-4 py-2.5 text-xs text-white font-mono placeholder-slate-600">
                </div>
                <p class="text-[11px] text-slate-400 mt-1.5">
                    When provided, the analyser activates Gemini 1.5/2.0 Flash to detect complex tax frauds, verify handwriting/stamps, and provide executive narrative summaries.
                </p>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="px-6 py-2.5 rounded-xl font-bold text-xs text-white bg-teal-600 hover:bg-teal-500 shadow-lg shadow-teal-500/20 transition flex items-center space-x-2">
                <i class="fa-solid fa-floppy-disk text-xs"></i>
                <span>Save Practice Settings</span>
            </button>
        </div>
    </form>

</div>
@endsection
