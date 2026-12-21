<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us — TaxKrit GST ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="max-w-4xl mx-auto px-4 py-10">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-5">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Company Information</span>
                    <h1 class="text-2xl font-extrabold text-slate-900 mt-1">About Us</h1>
                    <p class="text-xs text-slate-500 mt-1">TaxKrit GST ERP &bull; Mondique Solutions (OPC) Private Limited</p>
                </div>
                <a href="{{ url('/') }}" class="px-4 py-2 bg-slate-900 text-white text-xs font-bold rounded-xl hover:bg-slate-800">Back to Home</a>
            </div>

            <div class="space-y-4 text-sm leading-relaxed text-slate-700">
                <p>
                    <strong class="text-slate-900">Mondique Solutions (OPC) Private Limited</strong> is the company behind
                    <strong class="text-indigo-700">TaxKrit GST ERP</strong> — an all-in-one GST billing, invoicing,
                    multi-currency accounting, inventory, service &amp; AMC management, and online payment platform built for
                    modern Indian businesses.
                </p>
                <p>
                    Our mission is to simplify GST compliance, multi-branch operations, automated WhatsApp &amp; email
                    invoicing, and digital collections across Web, Android, and Windows Desktop.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2">
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Company Name</div>
                    <div class="text-sm font-bold text-slate-900 mt-1">Mondique Solutions (OPC) Private Limited</div>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Email ID</div>
                    <a href="mailto:admin@miondique.in" class="text-sm font-bold text-indigo-600 hover:underline mt-1 block">admin@miondique.in</a>
                </div>
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Mobile Number</div>
                    <a href="tel:+919425178303" class="text-sm font-bold text-indigo-600 hover:underline mt-1 block">9425178303</a>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-wrap gap-4 text-xs font-semibold text-indigo-600">
                <a href="{{ route('contact.us') }}" class="hover:underline">Contact Us</a>
                <a href="{{ route('policy.privacy') }}" class="hover:underline">Privacy Policy</a>
                <a href="{{ route('policy.refund') }}" class="hover:underline">Refund Policy</a>
                <a href="{{ route('policy.terms') }}" class="hover:underline">Terms &amp; Conditions</a>
            </div>
        </div>
    </div>
</body>
</html>
