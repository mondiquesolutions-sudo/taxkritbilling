@extends('layouts.app')
@section('title', 'Point of Sale (POS) & Barcode Terminal - TaxKrit ERP')

@section('content')
<div x-data="posTerminal()" x-init="initTerminal()" class="max-w-7xl mx-auto space-y-4">

    <!-- Top POS Header Bar -->
    <div class="bg-gradient-to-r from-slate-900 via-indigo-950 to-slate-900 text-white p-3.5 rounded-2xl border border-slate-800 shadow flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-emerald-500/20 border border-emerald-500/40 text-emerald-400 flex items-center justify-center text-lg">
                <i class="fa-solid fa-cash-register"></i>
            </div>
            <div>
                <h1 class="text-sm font-black flex items-center gap-2">
                    TaxKrit POS & Barcode Terminal
                    <span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-500 text-slate-950 uppercase tracking-wider">LIVE</span>
                </h1>
                <p class="text-xs text-slate-400 flex items-center gap-2">
                    <span><i class="fa-solid fa-user-shield text-slate-500 mr-1"></i> Cashier: <strong>{{ auth()->user()?->name ?? 'Cashier' }}</strong></span>
                    <span>&bull;</span>
                    <span x-text="clock"></span>
                </p>
            </div>
        </div>

        <!-- Branch Switcher & Quick Actions -->
        <div class="flex items-center gap-2.5">
            <!-- Active Branch Selector -->
            <div class="flex items-center gap-1.5 bg-slate-800/80 px-2.5 py-1 rounded-xl border border-slate-700 text-xs">
                <i class="fa-solid fa-store text-indigo-400"></i>
                <span class="text-slate-400">Branch:</span>
                <select x-model="branchId" class="bg-transparent text-white font-bold text-xs focus:outline-none border-none py-0.5 pr-2">
                    <option value="" class="bg-slate-900 text-white">Head Office ({{ $business->gstin ?: 'Primary' }})</option>
                    @foreach($branches as $br)
                        <option value="{{ $br->id }}" class="bg-slate-900 text-white" @selected($activeBranchId == $br->id)>
                            {{ $br->branch_name }} ({{ $br->state_code }}-{{ $br->gstin ?: $br->branch_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Fullscreen Button -->
            <button @click="toggleFullscreen()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-semibold border border-slate-700 transition" title="Toggle Fullscreen">
                <i class="fa-solid fa-expand mr-1"></i> Fullscreen
            </button>

            <!-- Back to ERP -->
            <a href="{{ route('invoices.index', ['type' => 'sales_invoice']) }}" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-semibold border border-slate-700 transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> ERP
            </a>
        </div>
    </div>

    <!-- Main Grid: Left Catalog & Scanner (7 cols) + Right Cart (5 cols) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">

        <!-- ================================================================= -->
        <!-- LEFT COLUMN: SCANNER BAR, SEARCH, CATEGORIES & PRODUCT GRID       -->
        <!-- ================================================================= -->
        <div class="lg:col-span-7 space-y-3">

            <!-- Scanner & Search Toolbar -->
            <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm space-y-2">
                <div class="flex items-center gap-2">
                    <!-- Barcode Input (Auto-focused & USB Gun Ready) -->
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                            <i class="fa-solid fa-barcode text-base"></i>
                        </div>
                        <input type="text"
                               x-ref="barcodeInput"
                               x-model="barcodeQuery"
                               @keydown.enter.prevent="handleBarcodeEnter()"
                               placeholder="Scan Barcode (Laser/Gun) or Type SKU / Product Name..."
                               class="w-full pl-9 pr-24 py-2.5 bg-slate-50 border border-slate-300 rounded-xl text-xs font-mono font-bold focus:bg-white focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                        <div class="absolute inset-y-0 right-1 flex items-center gap-1">
                            <button @click="handleBarcodeEnter()" type="button" class="px-2.5 py-1 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-[10px] font-bold">
                                Add (↵)
                            </button>
                        </div>
                    </div>

                    <!-- Camera Barcode Scanner Trigger -->
                    <button @click="openCameraScanner()" type="button" class="px-3 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-bold shadow-sm inline-flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fa-solid fa-camera"></i>
                        <span class="hidden sm:inline">Camera Scan</span>
                    </button>
                </div>

                <!-- Category Filter Pills -->
                <div class="flex items-center gap-1.5 overflow-x-auto pb-1 text-xs">
                    <button @click="selectedCategory = 'all'"
                            :class="selectedCategory === 'all' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                            class="px-3 py-1 rounded-lg font-bold whitespace-nowrap transition">
                        All Items ({{ count($products) }})
                    </button>
                    @foreach($categories as $cat)
                        <button @click="selectedCategory = '{{ $cat->id }}'"
                                :class="selectedCategory === '{{ $cat->id }}' ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                                class="px-3 py-1 rounded-lg font-bold whitespace-nowrap transition">
                            {{ $cat->name }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Product Cards Catalog Grid -->
            <div class="bg-white p-3 rounded-2xl border border-slate-200 shadow-sm">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-2.5 max-h-[520px] overflow-y-auto pr-1">
                    <template x-for="p in filteredProducts" :key="p.id">
                        <div @click="addToCart(p)"
                             class="p-2.5 rounded-xl border border-slate-200 hover:border-indigo-400 hover:shadow-md cursor-pointer transition flex flex-col justify-between bg-slate-50/50 hover:bg-white group">
                            <div>
                                <div class="flex items-start justify-between gap-1 mb-1">
                                    <span class="text-[10px] font-mono text-slate-400 truncate" x-text="p.sku || p.barcode || 'N/A'"></span>
                                    <span class="text-[9px] px-1.5 py-0.5 rounded font-black uppercase"
                                          :class="p.current_stock > 5 ? 'bg-emerald-100 text-emerald-800' : (p.current_stock > 0 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800')"
                                          x-text="p.current_stock + ' ' + (p.primary_unit ? (p.primary_unit.short_name || p.primary_unit.name || 'units') : 'units')">
                                    </span>
                                </div>
                                <h4 class="text-xs font-bold text-slate-900 line-clamp-2 leading-tight group-hover:text-indigo-600" x-text="p.name"></h4>
                            </div>
                            <div class="mt-2 pt-2 border-t border-slate-200/80 flex items-center justify-between">
                                <span class="text-xs font-black font-mono text-slate-900" x-text="'₹' + parseFloat(p.sales_price || 0).toFixed(2)"></span>
                                <span class="text-[10px] text-slate-500 font-semibold" x-text="'GST ' + parseFloat(p.gst_rate || 0) + '%'"></span>
                            </div>
                        </div>
                    </template>
                    <div x-show="filteredProducts.length === 0" class="col-span-full py-12 text-center text-slate-400 text-xs">
                        <i class="fa-solid fa-box-open text-3xl mb-2 block"></i>
                        No products match your search/category filter.
                    </div>
                </div>
            </div>
        </div>

        <!-- ================================================================= -->
        <!-- RIGHT COLUMN: LIVE CART & TENDER CHECKOUT                         -->
        <!-- ================================================================= -->
        <div class="lg:col-span-5 space-y-3">
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm flex flex-col h-full">

                <!-- Cart Header: Customer Selection -->
                <div class="p-3 border-b border-slate-200 bg-slate-50/80 rounded-t-2xl space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                            <i class="fa-solid fa-cart-shopping text-indigo-600"></i>
                            Billing Cart (<span x-text="cart.length"></span> items)
                        </span>
                        <button @click="clearCart()" x-show="cart.length > 0" class="text-[11px] text-rose-600 font-bold hover:underline">
                            Clear Cart
                        </button>
                    </div>

                    <!-- Customer Dropdown + Quick Add Customer -->
                    <div class="flex items-center gap-2">
                        <div class="relative flex-1">
                            <select x-model="selectedPartyId" class="w-full bg-white border border-slate-300 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-slate-800">
                                @foreach($parties as $p)
                                    <option value="{{ $p->id }}" @selected($p->id == $walkInCustomer?->id)>
                                        {{ $p->name }} {{ $p->phone ? '('.$p->phone.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button @click="showQuickPartyModal = true" type="button" class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold border border-slate-300" title="Quick Add Customer">
                            <i class="fa-solid fa-user-plus"></i>
                        </button>
                    </div>
                </div>

                <!-- Cart Items List (Scrollable) -->
                <div class="p-3 flex-1 overflow-y-auto max-h-[360px] divide-y divide-slate-100">
                    <template x-for="(item, idx) in cart" :key="item.product_id">
                        <div class="py-2.5 flex items-center justify-between gap-2 text-xs">
                            <div class="flex-1 min-w-0">
                                <div class="font-bold text-slate-900 truncate" x-text="item.name"></div>
                                <div class="text-[11px] text-slate-500 font-mono">
                                    <span x-text="'₹' + item.unit_price.toFixed(2)"></span> &bull;
                                    <span x-text="'GST ' + item.gst_rate + '%'"></span>
                                </div>
                            </div>

                            <!-- Quantity Controls -->
                            <div class="flex items-center gap-1 bg-slate-100 rounded-lg p-0.5 border border-slate-200">
                                <button @click="decrementQty(idx)" class="w-6 h-6 rounded bg-white font-bold text-slate-700 hover:bg-slate-200 flex items-center justify-center">-</button>
                                <input type="number" x-model.number="item.quantity" @input="updateItemTotal(item)" min="1" class="w-10 text-center font-mono font-bold bg-transparent border-none text-xs p-0 focus:outline-none">
                                <button @click="incrementQty(idx)" class="w-6 h-6 rounded bg-white font-bold text-slate-700 hover:bg-slate-200 flex items-center justify-center">+</button>
                            </div>

                            <!-- Line Total & Remove -->
                            <div class="text-right pl-2">
                                <div class="font-bold font-mono text-slate-900" x-text="'₹' + item.line_total.toFixed(2)"></div>
                                <button @click="removeFromCart(idx)" class="text-[10px] text-rose-500 hover:text-rose-700">
                                    <i class="fa-solid fa-trash-can"></i>
                                </button>
                            </div>
                        </div>
                    </template>

                    <div x-show="cart.length === 0" class="py-16 text-center text-slate-400 text-xs">
                        <i class="fa-solid fa-basket-shopping text-3xl mb-2 block text-slate-300"></i>
                        Cart is empty. Scan barcode or click items to bill.
                    </div>
                </div>

                <!-- Cart Summary & Fast Tender Bar -->
                <div class="p-4 bg-slate-50 border-t border-slate-200 rounded-b-2xl space-y-3">
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between text-slate-600">
                            <span>Taxable Subtotal:</span>
                            <span class="font-mono font-semibold" x-text="'₹' + totals.taxable.toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between text-slate-600">
                            <span>CGST + SGST (Tax):</span>
                            <span class="font-mono font-semibold text-indigo-600" x-text="'₹' + totals.tax.toFixed(2)"></span>
                        </div>
                        <div class="flex justify-between text-base font-black text-slate-900 pt-2 border-t border-slate-200">
                            <span>Grand Total:</span>
                            <span class="font-mono text-emerald-600 text-xl" x-text="'₹' + totals.grand.toFixed(2)"></span>
                        </div>
                    </div>

                    <!-- Checkout Tender Trigger Button -->
                    <button @click="openTenderModal()"
                            :disabled="cart.length === 0 || isCheckingOut"
                            class="w-full py-3 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-black text-sm rounded-xl shadow-lg transition flex items-center justify-center gap-2">
                        <i class="fa-solid fa-circle-check text-base"></i>
                        <span>PAY & PRINT BILL (F4)</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 1: TENDER & PAYMENT SETTLEMENT MODAL                            -->
    <!-- ===================================================================== -->
    <div x-show="showTenderModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-lg w-full border border-slate-200 shadow-2xl p-6 space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-slate-200">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center">
                        <i class="fa-solid fa-cash-register"></i>
                    </div>
                    <h3 class="font-black text-slate-900 text-base">Tender Payment & Settle Bill</h3>
                </div>
                <button @click="showTenderModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Amount Due Banner -->
            <div class="bg-slate-900 text-white p-4 rounded-xl flex items-center justify-between">
                <div>
                    <span class="text-xs text-slate-400 font-bold uppercase">Amount Due</span>
                    <div class="text-2xl font-black font-mono text-emerald-400" x-text="'₹' + totals.grand.toFixed(2)"></div>
                </div>
                <div class="text-right text-xs text-slate-400">
                    <div>Items: <strong class="text-white" x-text="cart.length"></strong></div>
                    <div>Qty: <strong class="text-white" x-text="totals.totalQty"></strong></div>
                </div>
            </div>

            <!-- Payment Method Pills -->
            <div class="grid grid-cols-3 gap-2">
                <button type="button" @click="paymentMode = 'cash'"
                        :class="paymentMode === 'cash' ? 'bg-emerald-600 text-white font-bold shadow' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="p-2.5 rounded-xl text-xs flex flex-col items-center gap-1 transition">
                    <i class="fa-solid fa-money-bill-wave text-base"></i>
                    <span>Cash</span>
                </button>
                <button type="button" @click="paymentMode = 'upi'"
                        :class="paymentMode === 'upi' ? 'bg-emerald-600 text-white font-bold shadow' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="p-2.5 rounded-xl text-xs flex flex-col items-center gap-1 transition">
                    <i class="fa-solid fa-qrcode text-base"></i>
                    <span>UPI QR</span>
                </button>
                <button type="button" @click="paymentMode = 'card'"
                        :class="paymentMode === 'card' ? 'bg-emerald-600 text-white font-bold shadow' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'"
                        class="p-2.5 rounded-xl text-xs flex flex-col items-center gap-1 transition">
                    <i class="fa-solid fa-credit-card text-base"></i>
                    <span>Card / POS</span>
                </button>
            </div>

            <!-- CASH MODE: Quick Currency Buttons & Change Return -->
            <div x-show="paymentMode === 'cash'" class="space-y-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-slate-600">Quick Note:</span>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <button type="button" @click="amountTendered = totals.grand" class="px-2.5 py-1 bg-white border rounded text-xs font-bold hover:bg-slate-100">Exact</button>
                        <button type="button" @click="amountTendered = 100" class="px-2.5 py-1 bg-white border rounded text-xs font-bold hover:bg-slate-100">₹100</button>
                        <button type="button" @click="amountTendered = 200" class="px-2.5 py-1 bg-white border rounded text-xs font-bold hover:bg-slate-100">₹200</button>
                        <button type="button" @click="amountTendered = 500" class="px-2.5 py-1 bg-white border rounded text-xs font-bold hover:bg-slate-100">₹500</button>
                        <button type="button" @click="amountTendered = 2000" class="px-2.5 py-1 bg-white border rounded text-xs font-bold hover:bg-slate-100">₹2000</button>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Cash Tendered *</label>
                        <input type="number" x-model.number="amountTendered" step="any" min="0"
                               class="w-full border border-slate-300 rounded-lg px-3 py-2 text-sm font-mono font-bold">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600 mb-1">Change Return</label>
                        <div class="w-full border rounded-lg px-3 py-2 text-sm font-mono font-bold"
                             :class="changeReturn >= 0 ? 'bg-emerald-50 text-emerald-700 border-emerald-300' : 'bg-rose-50 text-rose-700 border-rose-300'"
                             x-text="'₹' + (changeReturn >= 0 ? changeReturn.toFixed(2) : '0.00')">
                        </div>
                    </div>
                </div>
            </div>

            <!-- UPI QR MODE: Dynamic Bharat QR Code for Instant Customer Payment -->
            <div x-show="paymentMode === 'upi'" class="bg-indigo-50/60 p-4 rounded-xl border border-indigo-200 text-center space-y-2">
                <div class="text-xs font-bold text-indigo-900">Scan UPI QR to Pay</div>
                <div class="inline-block p-2 bg-white rounded-xl shadow border border-indigo-200">
                    <img :src="upiQrUrl" alt="UPI QR Code" class="w-40 h-40 object-contain mx-auto">
                </div>
                <div class="text-[11px] text-slate-600">
                    UPI ID: <strong class="font-mono text-slate-900">{{ $defaultBank?->upi_id ?: ($business->upi_id ?: 'taxkrit@okhdfcbank') }}</strong>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="showTenderModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-200">
                    Cancel
                </button>
                <button type="button" @click="submitCheckout()" :disabled="isCheckingOut"
                        class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white text-xs font-black rounded-xl shadow inline-flex items-center gap-1.5">
                    <i class="fa-solid" :class="isCheckingOut ? 'fa-spinner fa-spin' : 'fa-print'"></i>
                    <span x-text="isCheckingOut ? 'Billed & Printing...' : 'Complete & Print Bill (↵)'"></span>
                </button>
            </div>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 2: CAMERA BARCODE SCANNER MODAL (HTML5 CAMERA STREAM)           -->
    <!-- ===================================================================== -->
    <div x-show="showCameraModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-md w-full border border-slate-200 shadow-2xl p-5 space-y-3">
            <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-camera text-emerald-600"></i>
                    <h3 class="font-bold text-slate-900 text-sm">Scan Product Barcode / QR</h3>
                </div>
                <button @click="closeCameraScanner()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Video Preview Viewfinder -->
            <div class="relative bg-slate-950 rounded-xl overflow-hidden aspect-video flex items-center justify-center border-2 border-dashed border-emerald-500">
                <video x-ref="scannerVideo" class="w-full h-full object-cover" autoplay playsinline></video>
                <div class="absolute inset-0 pointer-events-none flex items-center justify-center">
                    <div class="w-48 h-28 border-2 border-emerald-400 rounded-lg shadow-[0_0_15px_rgba(16,185,129,0.5)]"></div>
                </div>
            </div>

            <p class="text-[11px] text-slate-500 text-center">
                Point your camera at the barcode or QR code on the item. It will auto-detect and beep!
            </p>

            <button @click="closeCameraScanner()" type="button" class="w-full py-2 bg-slate-100 text-slate-700 text-xs font-bold rounded-xl hover:bg-slate-200">
                Close Scanner
            </button>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- MODAL 3: QUICK CREATE CUSTOMER MODAL                                  -->
    <!-- ===================================================================== -->
    <div x-show="showQuickPartyModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto flex items-center justify-center p-4 bg-slate-950/70 backdrop-blur-sm">
        <div class="bg-white rounded-2xl max-w-sm w-full border border-slate-200 shadow-2xl p-5 space-y-3">
            <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                <h3 class="font-bold text-slate-900 text-sm flex items-center gap-1.5">
                    <i class="fa-solid fa-user-plus text-indigo-600"></i>
                    Quick Add Customer
                </h3>
                <button @click="showQuickPartyModal = false" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <div class="space-y-2.5 text-xs">
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Customer Name *</label>
                    <input type="text" x-model="newParty.name" placeholder="Customer Name" class="w-full border rounded-lg px-2.5 py-1.5 font-semibold">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">Mobile Number</label>
                    <input type="text" x-model="newParty.phone" placeholder="10-digit mobile" class="w-full border rounded-lg px-2.5 py-1.5 font-mono">
                </div>
                <div>
                    <label class="block font-bold text-slate-600 mb-1">GSTIN (Optional)</label>
                    <input type="text" x-model="newParty.gstin" placeholder="15-digit GSTIN" class="w-full border rounded-lg px-2.5 py-1.5 font-mono uppercase">
                </div>
            </div>

            <div class="flex items-center justify-end gap-2 pt-2">
                <button type="button" @click="showQuickPartyModal = false" class="px-3 py-1.5 bg-slate-100 text-slate-700 text-xs font-bold rounded-lg hover:bg-slate-200">
                    Cancel
                </button>
                <button type="button" @click="saveQuickParty()" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow">
                    Save Customer
                </button>
            </div>
        </div>
    </div>

</div>

<!-- Include HTML5-QRCode Library for Fast Camera Scanning -->
<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>

<script>
function posTerminal() {
    return {
        clock: '',
        branchId: '{{ $activeBranchId }}',
        selectedCategory: 'all',
        barcodeQuery: '',
        selectedPartyId: '{{ $walkInCustomer?->id }}',
        paymentMode: 'cash',
        amountTendered: 0,
        showTenderModal: false,
        showCameraModal: false,
        showQuickPartyModal: false,
        isCheckingOut: false,
        html5QrCode: null,

        newParty: {
            name: '',
            phone: '',
            gstin: ''
        },

        allProducts: @json($products),
        cart: [],

        get filteredProducts() {
            let list = this.allProducts;
            if (this.selectedCategory !== 'all') {
                list = list.filter(p => p.product_group_id == this.selectedCategory);
            }
            if (this.barcodeQuery.trim()) {
                const q = this.barcodeQuery.trim().toLowerCase();
                list = list.filter(p =>
                    (p.name && p.name.toLowerCase().includes(q)) ||
                    (p.sku && p.sku.toLowerCase().includes(q)) ||
                    (p.barcode && p.barcode.toLowerCase().includes(q)) ||
                    (p.hsn_sac_code && p.hsn_sac_code.toLowerCase().includes(q))
                );
            }
            return list;
        },

        get totals() {
            let taxable = 0;
            let tax = 0;
            let totalQty = 0;

            this.cart.forEach(item => {
                const lineBase = item.quantity * item.unit_price;
                const discount = lineBase * (item.discount_percent / 100);
                const lineTaxable = lineBase - discount;
                const lineTax = lineTaxable * (item.gst_rate / 100);

                taxable += lineTaxable;
                tax += lineTax;
                totalQty += item.quantity;
            });

            const grand = taxable + tax;
            return {
                taxable: taxable,
                tax: tax,
                totalQty: totalQty,
                grand: Math.round(grand * 100) / 100
            };
        },

        get changeReturn() {
            return (this.amountTendered || 0) - this.totals.grand;
        },

        get upiQrUrl() {
            const vpa = '{{ $defaultBank?->upi_id ?: ($business?->upi_id ?: "taxkrit@okhdfcbank") }}';
            const name = encodeURIComponent('{{ addslashes($business?->business_name ?? "TaxKrit ERP") }}');
            const amt = this.totals.grand.toFixed(2);
            const upiUri = `upi://pay?pa=${encodeURIComponent(vpa)}&pn=${name}&am=${amt}&cu=INR&tn=POS%20Bill`;
            return `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(upiUri)}`;
        },

        initTerminal() {
            this.updateClock();
            setInterval(() => this.updateClock(), 1000);

            // Focus barcode input by default
            this.$nextTick(() => {
                if (this.$refs.barcodeInput) {
                    this.$refs.barcodeInput.focus();
                }
            });

            // Global Keyboard Shortcuts (F4 = Checkout, Escape = Close Modal)
            window.addEventListener('keydown', (e) => {
                if (e.key === 'F4') {
                    e.preventDefault();
                    if (this.cart.length > 0) this.openTenderModal();
                }
                if (e.key === 'Escape') {
                    this.showTenderModal = false;
                    this.closeCameraScanner();
                    this.showQuickPartyModal = false;
                }
            });
        },

        updateClock() {
            const now = new Date();
            this.clock = now.toLocaleDateString('en-IN', { day: '2-digit', month: 'short', year: 'numeric' }) + ' ' + now.toLocaleTimeString('en-IN');
        },

        // Play positive beep sound using Web Audio API synthesized frequency
        playBeep() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = 880; // A5 note
                gain.gain.value = 0.2;
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.12);
            } catch(e) {}
        },

        // Handle Barcode Scanned via Gun or Typed
        handleBarcodeEnter() {
            const query = this.barcodeQuery.trim();
            if (!query) return;

            // 1. Direct barcode match
            let found = this.allProducts.find(p => p.barcode && p.barcode.toLowerCase() === query.toLowerCase());

            // 2. Direct SKU match
            if (!found) {
                found = this.allProducts.find(p => p.sku && p.sku.toLowerCase() === query.toLowerCase());
            }

            // 3. First item in search filter
            if (!found && this.filteredProducts.length > 0) {
                found = this.filteredProducts[0];
            }

            if (found) {
                this.addToCart(found);
                this.barcodeQuery = '';
                this.playBeep();
            } else {
                alert('No product found for barcode/code: ' + query);
            }
        },

        addToCart(product) {
            const existing = this.cart.find(c => c.product_id === product.id);
            if (existing) {
                existing.quantity += 1;
                this.updateItemTotal(existing);
            } else {
                const item = {
                    product_id: product.id,
                    name: product.name,
                    sku: product.sku,
                    unit_id: product.primary_unit_id,
                    unit_price: parseFloat(product.sales_price || 0),
                    quantity: 1,
                    discount_percent: 0,
                    gst_rate: parseFloat(product.gst_rate || 18),
                    line_total: parseFloat(product.sales_price || 0)
                };
                this.updateItemTotal(item);
                this.cart.push(item);
            }
            this.playBeep();
        },

        updateItemTotal(item) {
            const base = (item.quantity || 1) * item.unit_price;
            const disc = base * ((item.discount_percent || 0) / 100);
            const taxable = base - disc;
            const tax = taxable * ((item.gst_rate || 0) / 100);
            item.line_total = taxable + tax;
        },

        incrementQty(idx) {
            this.cart[idx].quantity += 1;
            this.updateItemTotal(this.cart[idx]);
        },

        decrementQty(idx) {
            if (this.cart[idx].quantity > 1) {
                this.cart[idx].quantity -= 1;
                this.updateItemTotal(this.cart[idx]);
            } else {
                this.removeFromCart(idx);
            }
        },

        removeFromCart(idx) {
            this.cart.splice(idx, 1);
        },

        clearCart() {
            if (confirm('Clear all items from current cart?')) {
                this.cart = [];
            }
        },

        openTenderModal() {
            this.amountTendered = this.totals.grand;
            this.showTenderModal = true;
        },

        toggleFullscreen() {
            if (!document.fullscreenElement) {
                document.documentElement.requestFullscreen().catch(() => {});
            } else {
                document.exitFullscreen().catch(() => {});
            }
        },

        // Camera Barcode Scanning
        openCameraScanner() {
            this.showCameraModal = true;
            this.$nextTick(() => {
                if (typeof Html5Qrcode !== 'undefined') {
                    this.html5QrCode = new Html5Qrcode("scannerVideo");
                    const config = { fps: 10, qrbox: { width: 250, height: 180 } };
                    this.html5QrCode.start(
                        { facingMode: "environment" },
                        config,
                        (decodedText) => {
                            this.barcodeQuery = decodedText;
                            this.handleBarcodeEnter();
                            this.closeCameraScanner();
                        },
                        () => {}
                    ).catch(err => {
                        console.warn("Camera start err:", err);
                    });
                }
            });
        },

        closeCameraScanner() {
            if (this.html5QrCode) {
                this.html5QrCode.stop().then(() => {
                    this.html5QrCode.clear();
                    this.html5QrCode = null;
                }).catch(() => {});
            }
            this.showCameraModal = false;
        },

        // Submit Checkout via AJAX
        async submitCheckout() {
            if (this.cart.length === 0) return;
            this.isCheckingOut = true;

            const payload = {
                branch_id: this.branchId || null,
                party_id: this.selectedPartyId,
                document_date: new Date().toISOString().slice(0, 10),
                payment_mode: this.paymentMode,
                amount_tendered: this.amountTendered || this.totals.grand,
                change_returned: this.changeReturn > 0 ? this.changeReturn : 0,
                items: this.cart.map(c => ({
                    product_id: c.product_id,
                    unit_id: c.unit_id,
                    quantity: c.quantity,
                    unit_price: c.unit_price,
                    discount_percent: c.discount_percent,
                    gst_rate: c.gst_rate
                }))
            };

            try {
                const res = await fetch("{{ route('pos.checkout') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                const data = await res.json();
                if (res.ok && data.status === 'success') {
                    this.showTenderModal = false;
                    this.cart = [];
                    // Open Thermal Receipt in printable window
                    window.open(data.receipt_url, '_blank', 'width=450,height=700');
                    alert(`✅ POS Sale #${data.invoice_no} billed successfully! (₹${data.grand_total.toFixed(2)})`);
                } else {
                    alert('Error billing sale: ' + (data.message || 'Validation error'));
                }
            } catch(e) {
                alert('Connection error occurred while processing checkout.');
            } finally {
                this.isCheckingOut = false;
            }
        },

        // Save Quick Customer
        async saveQuickParty() {
            if (!this.newParty.name.trim()) {
                alert('Please enter customer name');
                return;
            }

            try {
                const res = await fetch("{{ route('pos.quick-party') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(this.newParty)
                });

                const data = await res.json();
                if (res.ok && data.status === 'success') {
                    this.selectedPartyId = data.party.id;
                    this.showQuickPartyModal = false;
                    this.newParty = { name: '', phone: '', gstin: '' };
                    alert('Customer added: ' + data.party.name);
                }
            } catch(e) {
                alert('Error creating customer');
            }
        }
    };
}
</script>
@endsection
