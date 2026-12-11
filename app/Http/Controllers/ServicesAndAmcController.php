<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use App\Models\BusinessService;
use App\Models\AmcContract;
use App\Models\ServiceVisit;
use App\Models\Party;

class ServicesAndAmcController extends Controller
{
    /**
     * Services & AMC Main Workspace
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $businessId = $user->business_id;

        // Ensure business context exists
        $parties = Party::where('business_id', $businessId)->orderBy('name')->get();

        // 1. Services Catalog
        $services = collect([]);
        if (\Illuminate\Support\Facades\Schema::hasTable('business_services')) {
            $services = BusinessService::where('business_id', $businessId)->latest()->get();
        }

        // 2. AMC Contracts
        $amcContracts = collect([]);
        if (\Illuminate\Support\Facades\Schema::hasTable('amc_contracts')) {
            $amcQuery = AmcContract::where('business_id', $businessId)->with('party')->latest();

            if ($request->filled('status')) {
                $amcQuery->where('status', $request->input('status'));
            }

            if ($request->filled('search')) {
                $term = '%' . $request->input('search') . '%';
                $amcQuery->where(function ($q) use ($term) {
                    $q->where('contract_number', 'LIKE', $term)
                      ->orWhere('title', 'LIKE', $term);
                });
            }

            $amcContracts = $amcQuery->get();
        }

        // 3. Service Visits & Tickets
        $visits = collect([]);
        if (\Illuminate\Support\Facades\Schema::hasTable('service_visits')) {
            $visits = ServiceVisit::where('business_id', $businessId)
                ->with(['contract', 'party'])
                ->latest()
                ->take(20)
                ->get();
        }

        // Key KPI Metrics
        $activeAmcsCount = $amcContracts->where('status', 'active')->count();
        $totalAmcValue = $amcContracts->where('status', 'active')->sum('total_amount');
        
        $expiringSoonCount = $amcContracts->filter(function ($c) {
            return $c->status === 'active' && $c->end_date && now()->diffInDays($c->end_date, false) >= 0 && now()->diffInDays($c->end_date, false) <= 30;
        })->count();

        $pendingVisitsCount = $visits->whereIn('status', ['scheduled', 'in_progress'])->count();

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status' => 'success',
                'services' => $services,
                'amc_contracts' => $amcContracts,
                'visits' => $visits,
                'parties' => $parties,
                'metrics' => [
                    'active_amcs' => $activeAmcsCount,
                    'total_amc_value' => $totalAmcValue,
                    'expiring_soon' => $expiringSoonCount,
                    'pending_visits' => $pendingVisitsCount,
                ],
            ]);
        }

        return view('services.index', compact(
            'services',
            'amcContracts',
            'visits',
            'parties',
            'activeAmcsCount',
            'totalAmcValue',
            'expiringSoonCount',
            'pendingVisitsCount'
        ));
    }

    /**
     * Store Service in Catalog
     */
    public function serviceStore(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'service_name' => 'required|string|max:200',
            'service_code' => 'nullable|string|max:50',
            'sac_code'     => 'nullable|string|max:20',
            'category'     => 'required|string|max:100',
            'billing_type' => 'required|string|in:one_time,monthly,quarterly,annually,amc',
            'price'        => 'required|numeric|min:0',
            'gst_rate'     => 'required|numeric|in:0,5,12,18,28',
            'description'  => 'nullable|string',
        ]);

        $validated['business_id'] = $user->business_id;
        $validated['sac_code'] = $validated['sac_code'] ?: '9987';
        $validated['is_active'] = true;

        $service = BusinessService::create($validated);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['status' => 'success', 'message' => 'Service added to master catalog successfully.', 'service' => $service]);
        }

        return redirect()->route('services.index', ['tab' => 'catalog'])->with('success', 'Service added to master catalog successfully.');
    }

    /**
     * Store New AMC Contract
     */
    public function amcStore(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'party_id'             => 'required|exists:parties,id',
            'title'                => 'required|string|max:200',
            'contract_type'        => 'required|string|in:Comprehensive,Non-Comprehensive,Preventive,Labor Only',
            'start_date'           => 'required|date',
            'end_date'             => 'required|date|after:start_date',
            'contract_value'       => 'required|numeric|min:0',
            'billing_frequency'    => 'required|string',
            'visits_per_year'      => 'required|integer|min:1|max:52',
            'terms_and_conditions' => 'nullable|string',
            'notes'                => 'nullable|string',
        ]);

        $contractValue = (float)$validated['contract_value'];
        $tax = round($contractValue * 0.18, 2); // 18% GST standard on AMC
        $total = $contractValue + $tax;

        $contractNumber = 'AMC/' . date('Y') . '/' . strtoupper(Str::random(5));

        $contract = AmcContract::create([
            'business_id'          => $user->business_id,
            'party_id'             => $validated['party_id'],
            'contract_number'      => $contractNumber,
            'title'                => $validated['title'],
            'contract_type'        => $validated['contract_type'],
            'start_date'           => $validated['start_date'],
            'end_date'             => $validated['end_date'],
            'contract_value'       => $contractValue,
            'tax_amount'           => $tax,
            'total_amount'         => $total,
            'payment_status'       => 'unpaid',
            'billing_frequency'    => $validated['billing_frequency'],
            'visits_per_year'      => $validated['visits_per_year'],
            'visits_completed'     => 0,
            'status'               => 'active',
            'terms_and_conditions' => $validated['terms_and_conditions'] ?? null,
            'notes'                => $validated['notes'] ?? null,
        ]);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['status' => 'success', 'message' => "AMC Contract {$contractNumber} created successfully.", 'contract' => $contract]);
        }

        return redirect()->route('services.index', ['tab' => 'amc'])->with('success', "AMC Contract {$contractNumber} created successfully.");
    }

    /**
     * View AMC Contract Details
     */
    public function amcShow($id)
    {
        $user = Auth::user();
        $contract = AmcContract::where('business_id', $user->business_id)
            ->with(['party', 'visits'])
            ->findOrFail($id);

        return view('services.amc_show', compact('contract'));
    }

    /**
     * Log Service Visit / Ticket
     */
    public function visitStore(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'amc_contract_id'     => 'nullable|exists:amc_contracts,id',
            'party_id'            => 'nullable|exists:parties,id',
            'service_date'        => 'required|date',
            'visit_type'          => 'required|string|in:routine_amc,breakdown,installation,audit',
            'assigned_technician' => 'nullable|string|max:150',
            'issue_description'   => 'required|string',
            'cost'                => 'nullable|numeric|min:0',
        ]);

        $ticketNo = 'SRV-' . date('Ymd') . '-' . rand(100, 999);

        // If AMC contract provided, inherit party_id
        if (!empty($validated['amc_contract_id']) && empty($validated['party_id'])) {
            $amc = AmcContract::find($validated['amc_contract_id']);
            if ($amc) {
                $validated['party_id'] = $amc->party_id;
            }
        }

        $validated['business_id'] = $user->business_id;
        $validated['ticket_number'] = $ticketNo;
        $validated['status'] = 'scheduled';
        $validated['cost'] = (float)($validated['cost'] ?? 0);

        $visit = ServiceVisit::create($validated);

        // Increment visit count if routine AMC visit
        if (!empty($validated['amc_contract_id']) && $validated['visit_type'] === 'routine_amc') {
            AmcContract::where('id', $validated['amc_contract_id'])->increment('visits_completed');
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['status' => 'success', 'message' => "Service Ticket {$ticketNo} logged successfully.", 'visit' => $visit]);
        }

        return redirect()->route('services.index', ['tab' => 'tickets'])->with('success', "Service Ticket {$ticketNo} logged successfully.");
    }

    /**
     * Update Service Visit Status
     */
    public function visitUpdateStatus(Request $request, $id)
    {
        $user = Auth::user();
        $visit = ServiceVisit::where('business_id', $user->business_id)->findOrFail($id);

        $validated = $request->validate([
            'status'           => 'required|in:scheduled,in_progress,completed,cancelled',
            'resolution_notes' => 'nullable|string',
        ]);

        $visit->update($validated);

        return redirect()->back()->with('success', "Ticket {$visit->ticket_number} status updated.");
    }

    /**
     * Renew AMC Contract
     */
    public function amcRenew(Request $request, $id)
    {
        $user = Auth::user();
        $contract = AmcContract::where('business_id', $user->business_id)->findOrFail($id);

        // Extend 1 year from previous end date
        $newStart = date('Y-m-d', strtotime($contract->end_date . ' +1 day'));
        $newEnd = date('Y-m-d', strtotime($newStart . ' +1 year -1 day'));

        $contract->update([
            'start_date'       => $newStart,
            'end_date'         => $newEnd,
            'visits_completed' => 0,
            'status'           => 'active',
            'payment_status'   => 'unpaid',
        ]);

        return redirect()->back()->with('success', "Contract {$contract->contract_number} renewed until {$newEnd}.");
    }
}
