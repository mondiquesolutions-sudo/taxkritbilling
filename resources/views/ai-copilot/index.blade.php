@extends('layouts.app')
@section('title', 'AI Copilot — TaxKrit GST ERP')

@section('content')
<div class="space-y-6" x-data="aiCopilotApp()">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h2 class="text-xl font-bold text-slate-900">
                <i class="fa-solid fa-robot text-cyan-600 mr-2"></i>TaxKrit AI Copilot
            </h2>
            <p class="text-sm text-slate-500">Ask questions, check live GST &amp; receivables, inspect stock alerts, or create quick bills by voice or text.</p>
        </div>
        <span class="px-3 py-1.5 rounded-full text-xs font-bold bg-cyan-50 text-cyan-800 border border-cyan-200">
            <i class="fa-solid fa-bolt text-amber-500 mr-1"></i> Live Business Intelligence Active
        </span>
    </div>

    {{-- Live Business Pulse --}}
    <div class="grid grid-cols-2 lg:grid-cols-6 gap-3">
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-400">Today's Sales</div>
            <div class="mt-1 text-lg font-extrabold text-slate-900">₹{{ number_format($pulse['sales_today'], 0) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-400">Month Revenue</div>
            <div class="mt-1 text-lg font-extrabold text-indigo-700">₹{{ number_format($pulse['sales_month'], 0) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-400">Receivables</div>
            <div class="mt-1 text-lg font-extrabold text-emerald-600">₹{{ number_format($pulse['receivables'], 0) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-400">Payables</div>
            <div class="mt-1 text-lg font-extrabold text-rose-600">₹{{ number_format($pulse['payables'], 0) }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-400">Overdue Bills</div>
            <div class="mt-1 text-lg font-extrabold text-amber-600">{{ $pulse['overdue_count'] }}</div>
        </div>
        <div class="bg-white rounded-xl border border-slate-200 p-3.5 shadow-sm">
            <div class="text-[11px] font-bold uppercase text-slate-400">Low Stock</div>
            <div class="mt-1 text-lg font-extrabold text-cyan-700">{{ $pulse['low_stock_count'] }}</div>
        </div>
    </div>

    {{-- Main Copilot Chat Workspace --}}
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col" style="min-height: 480px;">
        {{-- Quick Prompts --}}
        <div class="px-5 py-3 bg-slate-50 border-b border-slate-200 flex flex-wrap gap-2">
            <span class="text-xs font-bold text-slate-500 self-center mr-1">Quick Ask:</span>
            @foreach([
                "What are today's sales?",
                "Show overdue invoices",
                "What is my GST liability?",
                "Check low stock items",
                "Top 5 customers",
                "Bank account balances",
                "Payroll & staff summary"
            ] as $chip)
                <button type="button" @click="sendPrompt(@js($chip))"
                        class="px-3 py-1 rounded-full text-xs font-semibold bg-white border border-slate-300 hover:border-cyan-500 hover:text-cyan-700 transition">
                    {{ $chip }}
                </button>
            @endforeach
        </div>

        {{-- Messages --}}
        <div id="copilotMessages" class="flex-1 p-5 space-y-4 overflow-y-auto max-h-[420px]">
            <template x-for="(msg, idx) in messages" :key="idx">
                <div :class="msg.role === 'user' ? 'flex justify-end' : 'flex justify-start'">
                    <div :class="msg.role === 'user'
                        ? 'bg-indigo-600 text-white rounded-2xl rounded-br-sm px-4 py-2.5 max-w-xl text-sm shadow-sm'
                        : 'bg-slate-100 text-slate-800 rounded-2xl rounded-bl-sm px-4 py-3 max-w-2xl text-sm border border-slate-200'">
                        <div class="whitespace-pre-line" x-text="msg.text"></div>
                        <template x-if="msg.items && msg.items.length > 0">
                            <div class="mt-3 space-y-1.5 border-t border-slate-200 pt-2">
                                <template x-for="(it, i) in msg.items" :key="i">
                                    <a :href="it.url" class="flex items-center justify-between gap-4 px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:border-indigo-400 text-xs transition">
                                        <span class="font-semibold text-slate-800" x-text="it.label"></span>
                                        <span class="font-mono font-bold text-indigo-700" x-text="it.value"></span>
                                    </a>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <div x-show="loading" class="flex justify-start">
                <div class="bg-slate-100 text-slate-500 rounded-2xl px-4 py-2.5 text-xs font-semibold animate-pulse">
                    <i class="fa-solid fa-circle-notch fa-spin mr-1.5"></i> Analyzing live business records...
                </div>
            </div>
        </div>

        {{-- Input Bar --}}
        <form @submit.prevent="sendPrompt(input)" class="p-4 border-t border-slate-200 bg-slate-50 flex items-center gap-2">
            <button type="button" @click="toggleVoice()"
                    :class="listening ? 'bg-rose-600 text-white animate-pulse' : 'bg-white text-slate-700 border border-slate-300 hover:bg-slate-100'"
                    class="px-3.5 py-2.5 rounded-xl text-sm font-bold transition" title="Voice Input">
                <i class="fa-solid fa-microphone"></i>
            </button>
            <input type="text" x-model="input" placeholder="Ask anything or type a command (e.g. 'Create bill for Ramesh ₹1500' or 'Show overdue invoices')..."
                   class="flex-1 bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-cyan-500">
            <button type="submit" :disabled="loading || !input.trim()"
                    class="px-5 py-2.5 bg-cyan-600 hover:bg-cyan-700 disabled:opacity-50 text-white text-xs font-bold rounded-xl shadow-sm">
                <i class="fa-solid fa-paper-plane mr-1"></i> Send
            </button>
        </form>
    </div>
</div>

<script>
function aiCopilotApp() {
    return {
        input: '',
        loading: false,
        listening: false,
        messages: [
            {
                role: 'assistant',
                text: "Hello! I am your TaxKrit AI Copilot. Ask me about today's sales, overdue invoices, GST liability, low stock items, top customers, bank balances, or give a quick billing command.",
                items: []
            }
        ],
        async sendPrompt(text) {
            const prompt = (text || '').trim();
            if (!prompt || this.loading) return;
            this.input = '';
            this.messages.push({ role: 'user', text: prompt, items: [] });
            this.loading = true;
            this.$nextTick(() => {
                const box = document.getElementById('copilotMessages');
                if (box) box.scrollTop = box.scrollHeight;
            });

            try {
                const res = await fetch(@js(route('ai-copilot.chat')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': @js(csrf_token()),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({ prompt })
                });
                const data = await res.json();
                this.messages.push({
                    role: 'assistant',
                    text: data.reply || 'Done.',
                    items: data.items || []
                });
            } catch (e) {
                this.messages.push({
                    role: 'assistant',
                    text: 'Network error while contacting AI Copilot. Please try again.',
                    items: []
                });
            } finally {
                this.loading = false;
                this.$nextTick(() => {
                    const box = document.getElementById('copilotMessages');
                    if (box) box.scrollTop = box.scrollHeight;
                });
            }
        },
        toggleVoice() {
            const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SR) {
                alert('Voice recognition is not supported in this browser. Please type your query.');
                return;
            }
            const recognition = new SR();
            recognition.lang = 'en-IN';
            recognition.interimResults = false;
            this.listening = true;
            recognition.onresult = (event) => {
                const transcript = event.results[0][0].transcript;
                this.listening = false;
                this.sendPrompt(transcript);
            };
            recognition.onerror = () => { this.listening = false; };
            recognition.onend = () => { this.listening = false; };
            recognition.start();
        }
    };
}
</script>
@endsection
