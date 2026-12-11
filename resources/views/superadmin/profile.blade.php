@extends('layouts.superadmin')
@section('title', 'SuperAdmin Profile & Platform GST Details — TaxKrit')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-black text-white flex items-center gap-2.5">
                <i class="fa-solid fa-user-shield text-amber-400"></i>
                SuperAdmin Profile & Organization GST Details
            </h2>
            <p class="text-xs text-slate-400 mt-1">Configure global SaaS platform statutory identifiers, official legal entity name, and master GSTIN</p>
        </div>
        <a href="{{ route('superadmin.dashboard') }}" class="px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition">
            &larr; Back to Dashboard
        </a>
    </div>

    {{-- Profile Card --}}
    <div class="bg-slate-900 border border-slate-800 rounded-3xl p-6 sm:p-8 shadow-xl text-slate-100">
        <form action="{{ route('superadmin.profile.update') }}" method="POST" class="space-y-6">
            @csrf
            @method('PUT')

            {{-- 1. Organization & Statutory GST Details --}}
            <div>
                <div class="flex items-center gap-2 pb-2 mb-4 border-b border-slate-800 text-amber-400 font-bold text-xs uppercase tracking-wider">
                    <i class="fa-solid fa-building-flag"></i>
                    Platform Organization & Statutory GSTIN
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    {{-- Company Name --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Company / Operating Entity Name *</label>
                        <input type="text" name="company_name" required
                               value="{{ old('company_name', $superadmin->company_name ?? 'Mondique Solutions (OPC) Private Limited') }}"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                    </div>

                    {{-- GSTIN --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">SuperAdmin / Organization GSTIN (15 Digits) *</label>
                        <input type="text" name="gstin" maxlength="15"
                               value="{{ old('gstin', $superadmin->gstin ?? '27AAECM1234F1Z5') }}"
                               placeholder="e.g. 27AAECM1234F1Z5"
                               class="w-full uppercase font-mono font-bold tracking-wider bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-amber-300 focus:outline-none focus:border-amber-500">
                        <span class="text-[10px] text-slate-400 mt-1 block">Used on SaaS invoices and system software licenses</span>
                    </div>

                    {{-- Address --}}
                    <div class="md:col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Registered Corporate / HQ Address</label>
                        <textarea name="address" rows="2"
                                  placeholder="Complete office address..."
                                  class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2 text-sm text-white focus:outline-none focus:border-amber-500">{{ old('address', $superadmin->address ?? 'Mondique Tower, Cyber City, Mumbai, Maharashtra, 400001') }}</textarea>
                    </div>
                </div>
            </div>

            {{-- 2. Master Admin Account Details --}}
            <div>
                <div class="flex items-center gap-2 pb-2 mb-4 border-b border-slate-800 text-amber-400 font-bold text-xs uppercase tracking-wider">
                    <i class="fa-solid fa-id-card-clip"></i>
                    Master Administrator Account Credentials
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    {{-- Name --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Administrator Full Name *</label>
                        <input type="text" name="name" required
                               value="{{ old('name', $superadmin->name) }}"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                    </div>

                    {{-- Phone --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Contact Phone Number</label>
                        <input type="tel" name="phone"
                               value="{{ old('phone', $superadmin->phone) }}"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                    </div>

                    {{-- Email --}}
                    <div class="md:col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">Master Email Address (Sign In ID) *</label>
                        <input type="email" name="email" required
                               value="{{ old('email', $superadmin->email) }}"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                    </div>

                    {{-- Password --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">New Password (Leave blank to keep current)</label>
                        <input type="password" name="password" placeholder="••••••••"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                    </div>

                    {{-- Confirm Password --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">Confirm New Password</label>
                        <input type="password" name="password_confirmation" placeholder="••••••••"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                    </div>
                </div>
            </div>

            {{-- 3. Customer Support Helpdesk Channels (Displayed on Business /support Page) --}}
            <div>
                <div class="flex items-center justify-between pb-2 mb-4 border-b border-slate-800">
                    <div class="text-amber-400 font-bold text-xs uppercase tracking-wider flex items-center gap-2">
                        <i class="fa-solid fa-headset"></i>
                        Official Helpdesk & Support Channels (Published to Business /support)
                    </div>
                    <span class="text-[10px] font-semibold text-emerald-400 bg-emerald-500/10 px-2 py-0.5 rounded-full border border-emerald-500/30">
                        <i class="fa-solid fa-satellite-dish mr-1"></i> Live Across All Tenants
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs">
                    {{-- Support Helpline / Phone Line --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">
                            <i class="fa-solid fa-phone text-indigo-400 mr-1"></i> Support Helpline / Phone Line *
                        </label>
                        <input type="text" name="support_phone" required
                               value="{{ old('support_phone', $superadmin->support_phone ?? '+91 99999 99999') }}"
                               placeholder="e.g. +91 99999 99999 or 1800-123-4567"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                        <span class="text-[10px] text-slate-400 mt-1 block">Primary phone line displayed for direct assistance</span>
                    </div>

                    {{-- Support Mobile / WhatsApp Line --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">
                            <i class="fa-brands fa-whatsapp text-emerald-400 mr-1"></i> Support Mobile / WhatsApp Number *
                        </label>
                        <input type="text" name="support_whatsapp" required
                               value="{{ old('support_whatsapp', $superadmin->support_whatsapp ?? '+91 99999 99999') }}"
                               placeholder="e.g. +91 99999 99999"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                        <span class="text-[10px] text-slate-400 mt-1 block">Generates one-click WhatsApp chat link for business users</span>
                    </div>

                    {{-- Support Email --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">
                            <i class="fa-solid fa-envelope text-indigo-400 mr-1"></i> Official Customer Support Email *
                        </label>
                        <input type="email" name="support_email" required
                               value="{{ old('support_email', $superadmin->support_email ?? 'care@mondique.in') }}"
                               placeholder="e.g. care@mondique.in"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                        <span class="text-[10px] text-slate-400 mt-1 block">Support desk destination for client ticket alerts</span>
                    </div>

                    {{-- Support Hours --}}
                    <div>
                        <label class="block font-bold text-slate-300 mb-1">
                            <i class="fa-solid fa-clock text-amber-400 mr-1"></i> Operational Hours & Schedule *
                        </label>
                        <input type="text" name="support_hours" required
                               value="{{ old('support_hours', $superadmin->support_hours ?? 'Mon-Sat, 10:00 AM - 7:00 PM IST') }}"
                               placeholder="e.g. Mon-Sat, 10:00 AM - 7:00 PM IST"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                        <span class="text-[10px] text-slate-400 mt-1 block">Hours displayed to clients regarding response expectations</span>
                    </div>

                    {{-- Website / Portal --}}
                    <div class="md:col-span-2">
                        <label class="block font-bold text-slate-300 mb-1">
                            <i class="fa-solid fa-globe text-sky-400 mr-1"></i> Developer / Official Portal Website URL
                        </label>
                        <input type="url" name="support_website"
                               value="{{ old('support_website', $superadmin->support_website ?? 'https://mondique.in') }}"
                               placeholder="e.g. https://mondique.in"
                               class="w-full bg-slate-800 border border-slate-700 rounded-xl px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-amber-500">
                    </div>
                </div>

                {{-- Live Preview Box --}}
                <div class="mt-4 p-4 rounded-2xl bg-slate-950 border border-slate-800 text-xs space-y-2">
                    <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fa-solid fa-eye text-amber-400"></i> Tenant Portal Live Display Preview:
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-1">
                        <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-800">
                            <div class="text-slate-400 text-[10px]">Email Desk:</div>
                            <div class="font-bold text-indigo-400 truncate">{{ $superadmin->support_email ?? 'care@mondique.in' }}</div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-800">
                            <div class="text-slate-400 text-[10px]">WhatsApp & Mobile:</div>
                            <div class="font-bold text-emerald-400 truncate">{{ $superadmin->support_whatsapp ?? '+91 99999 99999' }}</div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-800">
                            <div class="text-slate-400 text-[10px]">Hours:</div>
                            <div class="font-bold text-slate-300 truncate">{{ $superadmin->support_hours ?? 'Mon-Sat, 10:00 AM - 7:00 PM IST' }}</div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Action Buttons --}}
            <div class="pt-4 border-t border-slate-800 flex items-center justify-between">
                <span class="text-xs text-slate-400">
                    <i class="fa-solid fa-circle-check text-emerald-400 mr-1"></i> Changes publish instantly to all business tenant support desks
                </span>
                <button type="submit" class="px-6 py-2.5 bg-amber-500 hover:bg-amber-400 text-slate-950 font-black rounded-xl text-sm transition shadow-lg flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i> Save Profile, GST & Support Channels
                </button>
            </div>
        </form>
    </div>

</div>
@endsection
