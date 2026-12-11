<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us — TaxKrit GST ERP</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body class="bg-slate-50 text-slate-800 antialiased">
    <div class="max-w-5xl mx-auto px-4 py-10 space-y-6">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 sm:p-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-indigo-600">Support &amp; Helpdesk</span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Contact Us</h1>
                <p class="text-xs text-slate-500 mt-1">{{ $contactInfo['company'] }}</p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-xl hover:bg-indigo-700 transition">Business Login</a>
                <a href="{{ url('/') }}" class="px-4 py-2 bg-slate-900 text-white text-xs font-bold rounded-xl hover:bg-slate-800 transition">Back to Home</a>
            </div>
        </div>

        @if(session('success'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-2">
                <i class="fa-solid fa-circle-check text-emerald-600"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold">
                {{ $errors->first() }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6">
            {{-- Contact Information Card --}}
            <div class="lg:col-span-2 bg-gradient-to-br from-slate-900 to-indigo-950 text-white rounded-2xl p-6 space-y-5 shadow-sm">
                <div>
                    <h2 class="text-lg font-bold">Get in Touch</h2>
                    <p class="text-xs text-slate-300 mt-1">Questions about GST billing, payment gateways, subscriptions, or technical support? Reach out to our team.</p>
                </div>

                <div class="space-y-4 text-xs">
                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-xl bg-white/10 text-emerald-400 flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-envelope"></i>
                        </span>
                        <div>
                            <div class="text-slate-400 uppercase font-bold text-[10px]">Email Support</div>
                            <a href="mailto:{{ $contactInfo['email'] }}" class="text-white font-semibold hover:underline">{{ $contactInfo['email'] }}</a>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-xl bg-white/10 text-sky-400 flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-phone"></i>
                        </span>
                        <div>
                            <div class="text-slate-400 uppercase font-bold text-[10px]">Phone Helpline</div>
                            <a href="tel:{{ preg_replace('/\s+/', '', $contactInfo['phone']) }}" class="text-white font-semibold hover:underline">{{ $contactInfo['phone'] }}</a>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-xl bg-white/10 text-emerald-400 flex items-center justify-center flex-shrink-0">
                            <i class="fa-brands fa-whatsapp text-base"></i>
                        </span>
                        <div>
                            <div class="text-slate-400 uppercase font-bold text-[10px]">WhatsApp Support</div>
                            <span class="text-white font-semibold">{{ $contactInfo['whatsapp'] }}</span>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-xl bg-white/10 text-amber-400 flex items-center justify-center flex-shrink-0">
                            <i class="fa-regular fa-clock"></i>
                        </span>
                        <div>
                            <div class="text-slate-400 uppercase font-bold text-[10px]">Business Hours</div>
                            <span class="text-slate-200">{{ $contactInfo['hours'] }}</span>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <span class="w-9 h-9 rounded-xl bg-white/10 text-indigo-300 flex items-center justify-center flex-shrink-0">
                            <i class="fa-solid fa-location-dot"></i>
                        </span>
                        <div>
                            <div class="text-slate-400 uppercase font-bold text-[10px]">Office Address</div>
                            <span class="text-slate-200">{{ $contactInfo['address'] }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Contact Form --}}
            <div class="lg:col-span-3 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8">
                <h2 class="text-lg font-bold text-slate-900 mb-1">Send Us a Message</h2>
                <p class="text-xs text-slate-500 mb-5">Fill out the form below and our team will respond within 1 business day.</p>

                <form action="{{ route('contact.us.submit') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold uppercase text-slate-600 mb-1">Your Name *</label>
                            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Full Name"
                                   class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-600">
                        </div>
                        <div>
                            <label class="block font-bold uppercase text-slate-600 mb-1">Email Address *</label>
                            <input type="email" name="email" value="{{ old('email') }}" required placeholder="you@company.in"
                                   class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-600">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold uppercase text-slate-600 mb-1">Phone / WhatsApp</label>
                            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="+91 98XXXXXXXX"
                                   class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-600">
                        </div>
                        <div>
                            <label class="block font-bold uppercase text-slate-600 mb-1">Subject *</label>
                            <input type="text" name="subject" value="{{ old('subject') }}" required placeholder="e.g. Subscription / Payment / GST Help"
                                   class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-600">
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold uppercase text-slate-600 mb-1">Message *</label>
                        <textarea name="message" rows="4" required placeholder="Describe your query..."
                                  class="w-full px-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-600">{{ old('message') }}</textarea>
                    </div>

                    <button type="submit" class="w-full sm:w-auto px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow transition">
                        <i class="fa-solid fa-paper-plane mr-1.5"></i> Submit Message
                    </button>
                </form>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 px-6 py-4 flex flex-wrap items-center justify-center gap-4 text-xs font-semibold text-indigo-600">
            <a href="{{ route('policy.privacy') }}" class="hover:underline">Privacy Policy</a>
            <span class="text-slate-300">&bull;</span>
            <a href="{{ route('policy.refund') }}" class="hover:underline">Refund Policy</a>
            <span class="text-slate-300">&bull;</span>
            <a href="{{ route('policy.terms') }}" class="hover:underline">Terms &amp; Conditions</a>
        </div>
    </div>
</body>
</html>
