<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TaxKrit GST ERP — Business Sign In</title>
    <link rel="icon" type="image/png" href="{{ asset('images/taxkrit-logo.png') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="min-h-screen bg-slate-950 text-slate-100 flex items-center justify-center p-4">

    <div class="max-w-4xl w-full grid grid-cols-1 lg:grid-cols-12 bg-slate-900 border border-slate-800 rounded-3xl overflow-hidden shadow-2xl"
         x-data="{
            tab: 'password',
            email: '',
            password: '',
            mobile: '',
            channel: 'msg91_whatsapp',
            otp: '',
            otpSent: false,
            otpLoading: false,
            otpMsg: '',
            otpError: '',
            async sendOtp() {
                this.otpLoading = true;
                this.otpError = '';
                this.otpMsg = '';
                try {
                    const res = await fetch(@js(route('login.send-otp')), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' },
                        body: JSON.stringify({ mobile: this.mobile, channel: this.channel })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        this.otpError = data.message || 'Unable to send OTP.';
                    } else {
                        this.otpSent = true;
                        this.otpMsg = data.message;
                    }
                } catch (e) {
                    this.otpError = 'Network error while sending OTP.';
                } finally {
                    this.otpLoading = false;
                }
            },
            async verifyOtp() {
                this.otpLoading = true;
                this.otpError = '';
                try {
                    const res = await fetch(@js(route('login.verify-otp')), {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' },
                        body: JSON.stringify({ mobile: this.mobile, otp: this.otp })
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success) {
                        this.otpError = data.message || 'Invalid OTP.';
                    } else if (data.redirect) {
                        window.location.href = data.redirect;
                    }
                } catch (e) {
                    this.otpError = 'Network error verifying OTP.';
                } finally {
                    this.otpLoading = false;
                }
            }
         }">

        <!-- Left Column: Branding & Enterprise Features Highlight -->
        <div class="lg:col-span-5 bg-gradient-to-br from-indigo-950 via-slate-900 to-slate-950 p-8 border-b lg:border-b-0 lg:border-r border-slate-800 flex flex-col justify-between">
            <div class="space-y-6">
                <div class="flex items-center space-x-3.5">
                    <img src="{{ asset('images/taxkrit-logo.png') }}" alt="TaxKrit Logo" class="w-12 h-12 rounded-xl object-contain bg-white p-1 shadow-lg">
                    <div>
                        <h1 class="font-black text-xl text-white tracking-tight">TaxKrit ERP</h1>
                        <p class="text-xs text-emerald-400 font-semibold tracking-wide">SIMPLIFY TAX. EMPOWER TOMORROW.</p>
                    </div>
                </div>

                <div class="space-y-3.5 pt-2">
                    <div class="p-3.5 rounded-2xl bg-indigo-950/40 border border-indigo-800/40">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-indigo-600/20 text-indigo-400 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid fa-file-invoice text-sm"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white">GST Invoicing & E-Way Bills</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">7 professional templates with instant PDF & Excel downloads.</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-indigo-950/40 border border-indigo-800/40">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-emerald-600/20 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid fa-chart-pie text-sm"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white">Automated Tax Returns</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">1-click GSTR-1, GSTR-3B & financial P&L statement generation.</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-indigo-950/40 border border-indigo-800/40">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-amber-600/20 text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid fa-qrcode text-sm"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white">7 Indian Payment Gateways</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">Dynamic UPI QR codes, Razorpay, PhonePe & NEFT/RTGS receipts.</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-indigo-950/40 border border-indigo-800/40">
                        <div class="flex items-start gap-3">
                            <div class="w-8 h-8 rounded-lg bg-cyan-600/20 text-cyan-400 flex items-center justify-center shrink-0 mt-0.5">
                                <i class="fa-solid fa-boxes-stacked text-sm"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-white">Inventory & Multi-Branch</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">Switch branches, track HSN/SAC codes & real-time stock margins.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-800/80 text-[11px] text-slate-400 flex items-center justify-between">
                <span class="flex items-center gap-1.5"><i class="fa-solid fa-shield-halved text-emerald-400"></i> 256-Bit SSL Encrypted</span>
                <span>v2.0 Enterprise</span>
            </div>
        </div>

        <!-- Right Column: Business Login Form -->
        <div class="lg:col-span-7 p-8 sm:p-10 bg-white text-slate-800 flex flex-col justify-center">
            <div class="max-w-md mx-auto w-full space-y-6">
                <div>
                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight">Business Sign In</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-1">Sign in using Email/Password or Mobile OTP (WhatsApp / SMS).</p>
                </div>

                <div class="grid grid-cols-2 gap-2 p-1 bg-slate-100 rounded-xl border border-slate-200 text-xs font-bold">
                    <button type="button" @click="tab = 'password'" :class="tab === 'password' ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-500 hover:text-slate-800'" class="py-2 rounded-lg transition">
                        <i class="fa-solid fa-envelope mr-1"></i> Email &amp; Password
                    </button>
                    <button type="button" @click="tab = 'otp'" :class="tab === 'otp' ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500 hover:text-slate-800'" class="py-2 rounded-lg transition">
                        <i class="fa-solid fa-mobile-screen-button mr-1"></i> Mobile OTP
                    </button>
                </div>

                @if(session('success') || session('status'))
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-emerald-600"></i>
                        <span>{{ session('success') ?: session('status') }}</span>
                    </div>
                @endif

                @if(isset($errors) && $errors->any())
                    <div class="p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form x-show="tab === 'password'" action="{{ route('login.submit') }}" method="POST" class="space-y-4 text-sm">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Email / User ID *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-solid fa-envelope text-xs"></i>
                            </span>
                            <input type="email" name="email" x-model="email" placeholder="name@business.in" required 
                                   class="w-full pl-9 pr-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 text-slate-900 text-sm">
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600">Password *</label>
                            <a href="{{ route('password.request') }}" class="text-xs text-indigo-600 hover:text-indigo-800 font-bold hover:underline transition inline-flex items-center gap-1">
                                <i class="fa-solid fa-key text-[10px]"></i> Forgot Password?
                            </a>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-solid fa-lock text-xs"></i>
                            </span>
                            <input type="password" name="password" x-model="password" placeholder="••••••••" required 
                                   class="w-full pl-9 pr-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-indigo-600 focus:ring-2 focus:ring-indigo-100 text-slate-900 text-sm">
                        </div>
                    </div>

                    <button type="submit" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl shadow-lg shadow-indigo-600/20 hover:shadow-indigo-600/30 transition text-sm flex items-center justify-center gap-2">
                        <i class="fa-solid fa-right-to-bracket"></i> Sign In to Business Portal
                    </button>
                </form>

                <!-- Mobile OTP Login Form -->
                <div x-show="tab === 'otp'" x-cloak class="space-y-4 text-sm">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Registered 10-Digit Mobile *</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 font-bold text-xs">+91</span>
                            <input type="tel" x-model="mobile" maxlength="12" placeholder="98XXXXXXXX"
                                   class="w-full pl-11 pr-3.5 py-2.5 border border-slate-300 rounded-xl focus:outline-none focus:border-emerald-600 focus:ring-2 focus:ring-emerald-100 text-slate-900 font-mono text-sm">
                        </div>
                    </div>

                    <div x-show="otpError" x-cloak class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium" x-text="otpError"></div>
                    <div x-show="otpMsg" x-cloak class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-medium" x-text="otpMsg"></div>

                    <button type="button" @click="sendOtp()" :disabled="otpLoading || !mobile"
                            class="w-full py-2.5 bg-slate-800 hover:bg-slate-900 disabled:opacity-50 text-white font-bold rounded-xl text-xs flex items-center justify-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i>
                        <span x-text="otpSent ? 'Resend OTP' : 'Get OTP'"></span>
                    </button>

                    <div x-show="otpSent" x-cloak class="space-y-3 pt-2 border-t border-slate-200">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Enter 6-Digit OTP *</label>
                            <input type="text" x-model="otp" maxlength="6" placeholder="123456"
                                   class="w-full px-4 py-2.5 border border-slate-300 rounded-xl text-center font-mono text-lg tracking-widest focus:outline-none focus:border-emerald-600">
                        </div>
                        <button type="button" @click="verifyOtp()" :disabled="otpLoading || otp.length !== 6"
                                class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold rounded-xl shadow-lg text-sm flex items-center justify-center gap-2">
                            <i class="fa-solid fa-shield-check"></i> Verify OTP &amp; Sign In
                        </button>
                    </div>
                </div>

                <div class="relative flex py-2 items-center">
                    <div class="flex-grow border-t border-slate-200"></div>
                    <span class="flex-shrink mx-3 text-xs uppercase tracking-wider text-slate-400 font-bold">Or continue with</span>
                    <div class="flex-grow border-t border-slate-200"></div>
                </div>

                <a href="{{ route('auth.google') }}" class="w-full py-2.5 px-4 bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-bold rounded-xl shadow-sm hover:shadow transition text-sm flex items-center justify-center gap-2.5">
                    <svg class="w-4 h-4" viewBox="0 0 24 24">
                        <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                        <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                        <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                        <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                    </svg>
                    <span>Sign in with Google / Gmail</span>
                </a>

                <div class="text-center pt-4 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-2">
                    <a href="{{ route('signup') }}" class="text-xs sm:text-sm text-indigo-600 hover:text-indigo-800 font-bold inline-flex items-center gap-1.5 hover:underline">
                        <i class="fa-solid fa-user-plus"></i> New Business? Buy Subscription & Register &rarr;
                    </a>
                    <a href="{{ route('customer.login') }}" class="text-xs text-emerald-700 hover:text-emerald-900 font-bold inline-flex items-center gap-1 hover:underline">
                        <i class="fa-solid fa-user-check"></i> Customer Portal &rarr;
                    </a>
                </div>

                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-center gap-x-4 gap-y-1 text-[11px] text-slate-500">
                    <a href="{{ route('about.us') }}" target="_blank" class="hover:text-indigo-600 hover:underline font-medium">About Us</a>
                    <span class="text-slate-300">&bull;</span>
                    <a href="{{ route('contact.us') }}" target="_blank" class="hover:text-indigo-600 hover:underline font-medium">Contact Us</a>
                    <span class="text-slate-300">&bull;</span>
                    <a href="{{ route('policy.privacy') }}" target="_blank" class="hover:text-indigo-600 hover:underline font-medium">Privacy Policy</a>
                    <span class="text-slate-300">&bull;</span>
                    <a href="{{ route('policy.refund') }}" target="_blank" class="hover:text-indigo-600 hover:underline font-medium">Refund Policy</a>
                    <span class="text-slate-300">&bull;</span>
                    <a href="{{ route('policy.terms') }}" target="_blank" class="hover:text-indigo-600 hover:underline font-medium">Terms &amp; Conditions</a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
