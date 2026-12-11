<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaxKrit GST & ERP - Multi-Branch GSTIN Sign In</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4">

    <div class="max-w-5xl w-full grid grid-cols-1 lg:grid-cols-12 bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden shadow-2xl"
         x-data="{
            email: '',
            password: '',
            selectedBranchId: '{{ $branches->first()?->id }}'
         }">

        <!-- Left Column: Multi-Branch GSTIN Directory & Features -->
        <div class="lg:col-span-5 bg-gradient-to-br from-indigo-950 via-slate-900 to-slate-950 p-8 border-b lg:border-b-0 lg:border-r border-slate-800 flex flex-col justify-between">
            <div class="space-y-5">
                <div class="flex items-center space-x-3">
                    <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="w-12 h-12 rounded-xl object-contain bg-white p-1 shadow-lg">
                    <div>
                        <h1 class="font-bold text-lg text-white">TaxKrit Enterprise ERP</h1>
                        <p class="text-xs text-emerald-300">Simplify Tax. Empower Tomorrow.</p>
                    </div>
                </div>

                <div class="space-y-2 pt-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-indigo-400">Active Registered Branch GSTINs</div>
                    <div class="space-y-2 max-h-64 overflow-y-auto pr-1">
                        @forelse($branches as $b)
                            <div @click="selectedBranchId = '{{ $b->id }}'"
                                 :class="selectedBranchId == '{{ $b->id }}' ? 'border-indigo-500 bg-indigo-950/80' : 'border-slate-800 bg-slate-900/60'"
                                 class="p-3 rounded-xl border cursor-pointer transition hover:border-indigo-500/60">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-xs font-bold text-indigo-300">{{ $b->gstin }}</span>
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-slate-800 text-slate-300">
                                        {{ $b->state_code }} - {{ $b->state_name }}
                                    </span>
                                </div>
                                <div class="text-xs font-semibold text-white mt-1">{{ $b->branch_name }}</div>
                                <div class="text-[11px] text-slate-400">Code: {{ $b->branch_code }} | Prefix: {{ $b->invoice_prefix }}</div>
                            </div>
                        @empty
                            <div class="p-4 rounded-xl border border-dashed border-slate-700 bg-slate-900/40 text-center text-xs text-slate-400">
                                <i class="fa-solid fa-code-branch text-2xl text-slate-500 mb-2 block"></i>
                                No active business branch registered yet.<br>
                                <a href="{{ route('superadmin.login') }}" class="inline-block mt-3 px-3.5 py-1.5 bg-amber-500 text-slate-950 font-bold rounded-lg text-xs hover:bg-amber-400 transition">
                                    <i class="fa-solid fa-crown mr-1"></i> Register in SuperAdmin Portal
                                </a>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-800/80 text-xs text-slate-400 space-y-1">
                <div><i class="fa-solid fa-palette text-indigo-400 mr-1.5"></i> 7 Customizable GST Invoice Themes & JSON Export</div>
                <div><i class="fa-solid fa-building-columns text-emerald-400 mr-1.5"></i> 7 Indian Payment Gateways & NEFT/RTGS/IMPS</div>
            </div>
        </div>

        <!-- Right Column: Multi-GSTIN Login Form -->
        <div class="lg:col-span-7 p-8 bg-white text-slate-800 flex flex-col justify-center">
            <div class="max-w-md mx-auto w-full space-y-5">
                <div>
                    <h2 class="text-2xl font-black text-slate-900">Sign In to Your GSTIN Branch</h2>
                    <p class="text-xs text-slate-500 mt-1">Enter your business credentials and select the operating Branch GSTIN.</p>
                </div>

                @if($errors->any())
                    <div class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form action="{{ route('login.submit') }}" method="POST" class="space-y-4 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Email / User ID *</label>
                        <input type="email" name="email" x-model="email" placeholder="name@business.in" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 focus:outline-none focus:border-indigo-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-slate-600 mb-1">Password *</label>
                        <input type="password" name="password" x-model="password" placeholder="••••••••" required class="w-full border border-slate-300 rounded-xl px-3.5 py-2.5 focus:outline-none focus:border-indigo-600">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase text-indigo-700 mb-1">
                            <i class="fa-solid fa-code-branch mr-1"></i> Select Operating Multi-Branch GSTIN *
                        </label>
                        <select name="branch_id" x-model="selectedBranchId" class="w-full border-2 border-indigo-200 bg-indigo-50/40 rounded-xl px-3.5 py-2.5 font-mono text-xs font-bold text-slate-900">
                            @forelse($branches as $b)
                                <option value="{{ $b->id }}">
                                    {{ $b->gstin }} — {{ $b->branch_name }} ({{ $b->state_code }}-{{ $b->state_name }})
                                </option>
                            @empty
                                <option value="" disabled selected>No branch registered — Register via SuperAdmin first</option>
                            @endforelse
                        </select>
                        <p class="text-[11px] text-slate-400 mt-1">Determines origin State Code for CGST+SGST vs IGST and branch invoice numbering.</p>
                    </div>

                    <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-lg transition">
                        <i class="fa-solid fa-right-to-bracket mr-1.5"></i> Sign In to Selected GSTIN Branch
                    </button>
                </form>

                <div class="text-center pt-2 border-t border-slate-100">
                    <a href="{{ route('superadmin.login') }}" class="text-xs text-amber-600 hover:text-amber-700 font-bold inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-shield-halved"></i> Master SuperAdmin Control Portal &rarr;
                    </a>
                </div>
            </div>
        </div>
            </div>
        </div>
    </div>
</body>
</html>
