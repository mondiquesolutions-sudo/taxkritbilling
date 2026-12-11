<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Party;
use App\Models\Payment;
use Illuminate\Http\Request;

class CustomerPortalController extends Controller
{
    public static function makeCustomerToken(Party $party): string
    {
        $payload = base64_encode(json_encode([
            'party_id'    => $party->id,
            'business_id' => $party->business_id,
            'exp'         => now()->addDays(30)->timestamp,
        ]));
        $sig = hash_hmac('sha256', $payload, (string) config('app.key'));
        return 'CUST.' . $payload . '.' . $sig;
    }

    public static function resolveCustomerFromToken(?string $token): ?Party
    {
        if (!$token) {
            return null;
        }
        $token = trim(str_replace('Bearer ', '', $token));
        $parts = explode('.', $token);
        if (count($parts) !== 3 || $parts[0] !== 'CUST') {
            return null;
        }
        [$prefix, $payload, $sig] = $parts;
        $expected = hash_hmac('sha256', $payload, (string) config('app.key'));
        if (!hash_equals($expected, $sig)) {
            return null;
        }
        $data = json_decode((string) base64_decode($payload), true);
        if (!is_array($data) || empty($data['party_id']) || (!empty($data['exp']) && time() > (int) $data['exp'])) {
            return null;
        }
        return Party::with('business')->find($data['party_id']);
    }

    public static function makeReceiptToken(Payment $payment): string
    {
        return hash_hmac('sha256', 'cust-receipt:' . $payment->id . ':' . $payment->party_id, (string) config('app.key'));
    }

    public function showLoginForm()
    {
        if (session('customer_party_id') && Party::find(session('customer_party_id'))) {
            return redirect()->route('customer.dashboard');
        }
        return view('customer.login');
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'identifier'        => 'required|string|max:150',
            'verification_code' => 'required|string|max:100',
        ]);

        $ident = trim($validated['identifier']);
        $code  = trim($validated['verification_code']);
        $digits = preg_replace('/\D+/', '', $ident);
        $last10 = strlen($digits) >= 10 ? substr($digits, -10) : '';

        $candidates = Party::with('business')
            ->where('is_active', true)
            ->where(function ($q) use ($ident, $last10) {
                $q->whereRaw('LOWER(email) = ?', [strtolower($ident)]);
                if ($last10 !== '') {
                    $q->orWhere('phone', 'like', "%{$last10}%")
                      ->orWhere('whatsapp_number', 'like', "%{$last10}%");
                }
            })
            ->get();

        $matchedParty = null;
        foreach ($candidates as $party) {
            if ($party->party_code && strcasecmp($party->party_code, $code) === 0) {
                $matchedParty = $party;
                break;
            }
            $hasInvoice = Invoice::where('party_id', $party->id)
                ->where('business_id', $party->business_id)
                ->where('document_number', $code)
                ->exists();
            if ($hasInvoice) {
                $matchedParty = $party;
                break;
            }
        }

        if (!$matchedParty) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'No matching customer found for that Email/Phone and Invoice No / Party Code.',
                ], 422);
            }
            return back()->withInput()->with('error', 'No matching customer found. Please check your Email/Phone and Invoice Number (or Party Code).');
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status'   => 'success',
                'token'    => self::makeCustomerToken($matchedParty),
                'customer' => $matchedParty,
                'business' => $matchedParty->business,
            ]);
        }

        session(['customer_party_id' => $matchedParty->id]);
        return redirect()->route('customer.dashboard');
    }

    public function logout(Request $request)
    {
        session()->forget('customer_party_id');
        return redirect()->route('customer.login')->with('success', 'Signed out of Customer Portal.');
    }

    public function dashboard(Request $request)
    {
        $party = null;
        if ($request->expectsJson() || $request->is('api/*')) {
            $token = $request->bearerToken() ?: $request->query('token');
            $party = self::resolveCustomerFromToken($token);
            if (!$party) {
                return response()->json(['status' => 'error', 'message' => 'Customer session expired. Please sign in again.'], 401);
            }
        } else {
            $partyId = session('customer_party_id');
            $party = $partyId ? Party::with('business')->find($partyId) : null;
            if (!$party) {
                return redirect()->route('customer.login')->with('error', 'Please sign in to access the Customer Portal.');
            }
        }

        $business = $party->business;
        $invoices = Invoice::where('party_id', $party->id)
            ->where('business_id', $party->business_id)
            ->latest('document_date')
            ->latest('id')
            ->get();

        $payments = Payment::with('invoice')
            ->where('party_id', $party->id)
            ->where('business_id', $party->business_id)
            ->latest('payment_date')
            ->latest('id')
            ->get();

        $salesInvoices = $invoices->where('document_type', 'sales_invoice');
        $summary = [
            'total_billed'  => round((float) $salesInvoices->sum('grand_total'), 2),
            'total_paid'    => round((float) $payments->where('payment_type', 'payment_received')->where('status', 'Success')->sum('amount'), 2),
            'balance_due'   => round((float) $salesInvoices->sum('balance_due'), 2),
            'invoice_count' => $invoices->count(),
            'pending_count' => $salesInvoices->where('balance_due', '>', 0)->count(),
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            $invoiceList = $invoices->map(function ($inv) {
                $arr = $inv->toArray();
                $arr['public_pay_url'] = $inv->getPublicPaymentUrl();
                $arr['public_pdf_url'] = $inv->getPublicPdfUrl();
                return $arr;
            })->values();

            $paymentList = $payments->map(function ($p) {
                $arr = $p->toArray();
                $arr['invoice_number'] = $p->invoice?->document_number;
                $arr['public_receipt_url'] = route('customer.receipt.public', [
                    'payment' => $p->id,
                    'token'   => self::makeReceiptToken($p),
                ]);
                return $arr;
            })->values();

            return response()->json([
                'status'   => 'success',
                'customer' => $party,
                'business' => $business,
                'summary'  => $summary,
                'invoices' => $invoiceList,
                'payments' => $paymentList,
            ]);
        }

        return view('customer.dashboard', compact('party', 'business', 'summary', 'invoices', 'payments'));
    }

    public function receiptVoucher(Request $request, Payment $payment)
    {
        $sessionPartyId = session('customer_party_id');
        $token = (string) $request->query('token', '');
        $validToken = $token !== '' && hash_equals(self::makeReceiptToken($payment), $token);

        abort_unless(($sessionPartyId && (int) $sessionPartyId === (int) $payment->party_id) || $validToken, 403);

        $payment->load(['party', 'invoice', 'business']);
        $business = $payment->business;
        return view('payments.receipt-voucher', compact('payment', 'business'));
    }
}
