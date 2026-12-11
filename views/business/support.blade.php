@extends('layouts.app')
@section('title', 'Support Center — TaxKrit GST ERP')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    {{-- Support Banner --}}
    <div class="rounded-2xl overflow-hidden shadow-sm" style="background: linear-gradient(120deg, #0f766e 0%, #0ea5e9 100%);">
        <div class="px-7 py-6">
            <div class="text-xs font-bold uppercase tracking-widest text-teal-200 mb-1">Support Center</div>
            <h1 class="text-2xl font-black text-white">Need Help with TaxKrit GST ERP?</h1>
            <p class="text-teal-100 text-sm mt-1">
                <i class="fa-solid fa-headset mr-1"></i>
                We're here to help — reach out via email, WhatsApp, or submit a support ticket below.
            </p>
            <p class="text-teal-200 text-xs mt-2 italic">SIMPLIFY TAX. EMPOWER TOMORROW.</p>
        </div>
    </div>

    {{-- 3 Support Channel Cards --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-center">
            <div class="w-12 h-12 mx-auto bg-indigo-50 rounded-xl flex items-center justify-center mb-3">
                <i class="fa-solid fa-envelope text-indigo-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm mb-1">Email Support</h3>
            <a href="mailto:care@mondique.in" class="text-indigo-600 font-mono text-sm hover:underline">care@mondique.in</a>
            <p class="text-xs text-slate-500 mt-2">Expected reply within 24 hours</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-center">
            <div class="w-12 h-12 mx-auto bg-emerald-50 rounded-xl flex items-center justify-center mb-3">
                <i class="fa-brands fa-whatsapp text-emerald-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm mb-1">WhatsApp Support</h3>
            <a href="https://wa.me/919999999999" target="_blank" class="text-emerald-600 font-mono text-sm hover:underline">+91 99999 99999</a>
            <p class="text-xs text-slate-500 mt-2">Chat with us Mon-Sat, 10 AM - 7 PM IST</p>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5 text-center">
            <div class="w-12 h-12 mx-auto bg-sky-50 rounded-xl flex items-center justify-center mb-3">
                <i class="fa-solid fa-globe text-sky-600 text-xl"></i>
            </div>
            <h3 class="font-bold text-slate-900 text-sm mb-1">Website</h3>
            <a href="https://mondique.in" target="_blank" class="text-sky-600 text-sm hover:underline font-semibold">mondique.in</a>
            <p class="text-xs text-slate-500 mt-2">Visit for updates, docs & announcements</p>
        </div>
    </div>

    {{-- Support Ticket Form --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h3 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
            <i class="fa-solid fa-ticket text-amber-500"></i>
            Submit a Support Ticket
        </h3>
        <form action="{{ route('support.ticket') }}" method="POST" class="space-y-4 text-sm">
            @csrf
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Subject *</label>
                    <input type="text" name="subject" required placeholder="Brief description of your issue"
                           class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm" value="{{ old('subject') }}">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Issue Category *</label>
                    <select name="category" required class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">
                        <option value="">-- Select Category --</option>
                        <option value="billing_issue">Billing Issue</option>
                        <option value="gst_filing_help">GST Filing Help</option>
                        <option value="software_bug">Software Bug</option>
                        <option value="feature_request">Feature Request</option>
                        <option value="license_activation">License Activation</option>
                        <option value="android_app">Android App Issue</option>
                        <option value="other">Other</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">Description *</label>
                <textarea name="description" rows="4" required placeholder="Describe your issue in detail..."
                          class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm">{{ old('description') }}</textarea>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="px-5 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-sm text-sm">
                    <i class="fa-solid fa-paper-plane mr-1"></i> Submit Ticket
                </button>
            </div>
        </form>
    </div>

    {{-- FAQ Section --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <h3 class="font-bold text-slate-900 text-sm mb-4 flex items-center gap-2">
            <i class="fa-solid fa-circle-question text-teal-500"></i>
            Frequently Asked Questions
        </h3>
        @php
        $faqs = [
            ['q' => 'How do I generate a GSTR-1 report?', 'a' => 'Navigate to GST Center from the sidebar menu. Select the filing period (month/quarter) and click "Generate GSTR-1". The system automatically maps your sales invoices to the correct GSTR-1 tables (B2B, B2C, HSN Summary). You can download the JSON file for direct upload on the GST Portal.'],
            ['q' => 'How do I add multiple GSTIN branches?', 'a' => 'Go to Multi-Branch GSTINs & Users from the sidebar. Click "Add Branch GSTIN" and enter the branch GSTIN, state code, and branch name. Each branch operates independently with its own invoice numbering series. Use the top header branch switcher to switch between GSTINs.'],
            ['q' => 'How does the AI Bill Scanner work?', 'a' => 'In the Purchase Bills tab, click "AI Scan Purchase Bill" and upload a photo or PDF of the vendor bill. The AI engine extracts invoice number, date, vendor GSTIN, line items, tax amounts, and grand total. Review the extracted data and click "Create Purchase Bill" to auto-fill and save the entry.'],
            ['q' => 'How do I set up BHIM UPI for payment collection?', 'a' => 'Go to Business Profile & Gateways from the sidebar. Enter your BHIM UPI ID (e.g., business@upi or 9876543210@okhdfcbank). Once saved, a dynamic QR code will appear on every invoice with the exact due amount, enabling customers to scan and pay instantly.'],
            ['q' => 'Can I share invoices via WhatsApp?', 'a' => 'Yes! On any Sales Invoice or Quotation, click the "Send to Customer" button. You can send via Email (with PDF attached), WhatsApp (opens the WhatsApp chat with a pre-formatted message and invoice link), or both simultaneously.'],
            ['q' => 'How do I install the Android mobile app?', 'a' => 'From the Business Dashboard, click "Download Android APK". Enable "Install from unknown sources" in your Android settings, then open the downloaded APK file. The app syncs with your web ERP account and works offline for invoicing, barcode scanning, and stock management.'],
        ];
        @endphp
        <div class="space-y-2" x-data="{ openFaq: null }">
            @foreach($faqs as $i => $faq)
            <div class="border border-slate-200 rounded-xl overflow-hidden">
                <button type="button" @click="openFaq = openFaq === {{ $i }} ? null : {{ $i }}"
                        class="w-full px-4 py-3 flex items-center justify-between text-left hover:bg-slate-50 transition">
                    <span class="font-semibold text-slate-800 text-sm">{{ $faq['q'] }}</span>
                    <i class="fa-solid fa-chevron-down text-slate-400 text-xs transition-transform"
                       :class="{'rotate-180': openFaq === {{ $i }}}"></i>
                </button>
                <div x-show="openFaq === {{ $i }}" x-collapse class="px-4 pb-3 text-xs text-slate-600 leading-relaxed border-t border-slate-100">
                    {{ $faq['a'] }}
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- Developer Credit --}}
    <div class="text-center text-xs text-slate-400 pb-4">
        <p>Developed & Maintained by <a href="https://mondique.in" target="_blank" class="text-indigo-500 font-semibold hover:underline">Mondique Solutions (OPC) Private Limited</a></p>
    </div>

</div>
@endsection
