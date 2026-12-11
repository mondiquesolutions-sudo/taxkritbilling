<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\CrmLead;
use App\Models\CrmActivity;
use App\Models\Party;

class CrmController extends Controller
{
    /**
     * CRM Pipeline & Leads Dashboard
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $businessId = $user->business_id;

        $leads = collect([]);
        $activities = collect([]);

        if (\Illuminate\Support\Facades\Schema::hasTable('crm_leads')) {
            $query = CrmLead::where('business_id', $businessId)->with('activities')->latest();

            if ($request->filled('stage')) {
                $query->where('stage', $request->input('stage'));
            }

            if ($request->filled('priority')) {
                $query->where('priority', $request->input('priority'));
            }

            if ($request->filled('search')) {
                $term = '%' . $request->input('search') . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('lead_name', 'LIKE', $term)
                      ->orWhere('company_name', 'LIKE', $term)
                      ->orWhere('phone', 'LIKE', $term)
                      ->orWhere('email', 'LIKE', $term);
                });
            }

            $leads = $query->get();
        }

        if (\Illuminate\Support\Facades\Schema::hasTable('crm_activities')) {
            $activities = CrmActivity::where('business_id', $businessId)
                ->with('lead')
                ->latest()
                ->take(15)
                ->get();
        }

        // Pipeline Stages for Kanban
        $stages = [
            'new'         => ['label' => 'New Inquiries',     'color' => 'blue',   'leads' => $leads->where('stage', 'new')],
            'contacted'   => ['label' => 'Contacted / Pitch', 'color' => 'indigo', 'leads' => $leads->where('stage', 'contacted')],
            'qualified'   => ['label' => 'Qualified Need',    'color' => 'purple', 'leads' => $leads->where('stage', 'qualified')],
            'proposal'    => ['label' => 'Proposal Sent',     'color' => 'amber',  'leads' => $leads->where('stage', 'proposal')],
            'negotiation' => ['label' => 'Negotiation',       'color' => 'orange', 'leads' => $leads->where('stage', 'negotiation')],
            'won'         => ['label' => 'Won / Closed',      'color' => 'emerald','leads' => $leads->where('stage', 'won')],
            'lost'        => ['label' => 'Lost Opportunity',  'color' => 'rose',   'leads' => $leads->where('stage', 'lost')],
        ];

        // Key Metrics
        $totalPipelineValue = $leads->whereNotIn('stage', ['won', 'lost'])->sum('estimated_value');
        $wonValue = $leads->where('stage', 'won')->sum('estimated_value');
        $activeLeadsCount = $leads->whereNotIn('stage', ['won', 'lost'])->count();
        $totalLeadsCount = $leads->count();
        $winRate = $totalLeadsCount > 0 ? round(($leads->where('stage', 'won')->count() / $totalLeadsCount) * 100, 1) : 0;

        $dueFollowUps = $activities->where('status', 'pending');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'status' => 'success',
                'leads' => $leads,
                'activities' => $activities,
                'metrics' => [
                    'pipeline_value' => $totalPipelineValue,
                    'won_value' => $wonValue,
                    'active_leads' => $activeLeadsCount,
                    'win_rate' => $winRate,
                ],
            ]);
        }

        return view('crm.index', compact(
            'leads',
            'stages',
            'activities',
            'totalPipelineValue',
            'wonValue',
            'activeLeadsCount',
            'winRate',
            'dueFollowUps'
        ));
    }

    /**
     * Store New Lead
     */
    public function leadStore(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'lead_name'           => 'required|string|max:150',
            'company_name'        => 'nullable|string|max:200',
            'email'               => 'nullable|email|max:150',
            'phone'               => 'nullable|string|max:30',
            'lead_source'         => 'required|string',
            'priority'            => 'required|in:hot,warm,cold',
            'estimated_value'     => 'required|numeric|min:0',
            'expected_close_date' => 'nullable|date',
            'assigned_to'         => 'nullable|string|max:150',
            'notes'               => 'nullable|string',
        ]);

        $validated['business_id'] = $user->business_id;
        $validated['stage'] = 'new';

        $lead = CrmLead::create($validated);

        // Auto-create initial activity note
        if (!empty($validated['notes'])) {
            CrmActivity::create([
                'business_id'   => $user->business_id,
                'crm_lead_id'   => $lead->id,
                'activity_type' => 'note',
                'subject'       => 'Initial Inquiry Logged',
                'description'   => $validated['notes'],
                'status'        => 'completed',
                'created_by'    => $user->name,
                'completed_at'  => now(),
            ]);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['status' => 'success', 'message' => "Lead '{$lead->lead_name}' added to CRM pipeline.", 'lead' => $lead]);
        }

        return redirect()->route('crm.index')->with('success', "Lead '{$lead->lead_name}' added to CRM pipeline.");
    }

    /**
     * Update Lead Stage
     */
    public function leadUpdateStage(Request $request, $id)
    {
        $user = Auth::user();
        $lead = CrmLead::where('business_id', $user->business_id)->findOrFail($id);

        $validated = $request->validate([
            'stage'       => 'required|in:new,contacted,qualified,proposal,negotiation,won,lost',
            'lost_reason' => 'nullable|string|max:255',
        ]);

        $lead->update($validated);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['status' => 'success', 'message' => "Lead stage updated to '" . ucfirst($validated['stage']) . "'.", 'lead' => $lead]);
        }

        return redirect()->back()->with('success', "Lead stage updated to '" . ucfirst($validated['stage']) . "'.");
    }

    /**
     * Log CRM Activity (Call, Meeting, Follow-up)
     */
    public function activityStore(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'crm_lead_id'   => 'required|exists:crm_leads,id',
            'activity_type' => 'required|in:call,meeting,email,note,whatsapp,follow_up',
            'subject'       => 'required|string|max:200',
            'description'   => 'nullable|string',
            'due_date'      => 'nullable|date',
        ]);

        $validated['business_id'] = $user->business_id;
        $validated['created_by'] = $user->name;
        $validated['status'] = 'pending';

        $activity = CrmActivity::create($validated);

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['status' => 'success', 'message' => 'Follow-up activity logged successfully.', 'activity' => $activity]);
        }

        return redirect()->back()->with('success', 'Follow-up activity logged successfully.');
    }

    /**
     * Mark Activity as Completed
     */
    public function activityComplete($id)
    {
        $user = Auth::user();
        $activity = CrmActivity::where('business_id', $user->business_id)->findOrFail($id);

        $activity->update([
            'status'       => 'completed',
            'completed_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Activity marked as completed.');
    }

    /**
     * 1-Click Convert Won Lead to Customer in Party Master
     */
    public function convertToParty($id)
    {
        $user = Auth::user();
        $lead = CrmLead::where('business_id', $user->business_id)->findOrFail($id);

        if ($lead->party_id) {
            return redirect()->back()->with('info', 'This lead is already converted to a customer.');
        }

        // Create Party
        $party = Party::create([
            'business_id' => $user->business_id,
            'name'        => $lead->company_name ?: $lead->lead_name,
            'party_type'  => 'customer',
            'phone'       => $lead->phone,
            'email'       => $lead->email,
            'status'      => 'active',
            'notes'       => "Converted from CRM Lead (Source: {$lead->lead_source}, Value: ₹{$lead->estimated_value})",
        ]);

        $lead->update([
            'party_id' => $party->id,
            'stage'    => 'won',
        ]);

        return redirect()->route('parties.index')->with('success', "Lead successfully converted to Customer '{$party->name}'. Ready for Invoicing & AMC!");
    }
}
