<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CaController extends Controller
{
    public function index()
    {
        $business = auth()->user()->business;
        $caList = User::where('business_id', $business->id)
            ->where(function($q) {
                $q->where('role', 'ca')
                  ->orWhere('role', 'accountant');
            })
            ->orderByDesc('created_at')
            ->get();

        return view('ca.index', compact('caList', 'business'));
    }

    public function store(Request $request)
    {
        $business = auth()->user()->business;
        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'email'        => 'required|email|unique:users,email',
            'mobile'       => 'nullable|string|max:15',
            'icai_reg_no'  => 'nullable|string|max:20',
            'ca_firm_name' => 'nullable|string|max:150',
            'access_level' => 'required|in:gst_reports_only,full_reports,full_erp',
        ]);

        User::create([
            'business_id'      => $business->id,
            'name'             => $data['name'],
            'email'            => $data['email'],
            'phone'            => $data['mobile'] ?? null,
            'password'         => Hash::make('TaxKrit@CA123'),
            'role'             => 'accountant',
            'is_active'        => true,
            'permissions_json' => [
                'display_role' => 'ca',
                'icai_reg_no'  => $data['icai_reg_no'] ?? null,
                'ca_firm_name' => $data['ca_firm_name'] ?? null,
                'access_level' => $data['access_level'],
            ],
        ]);

        return back()->with('success', 'CA / Auditor access granted successfully. Default password: TaxKrit@CA123');
    }

    public function destroy(User $user)
    {
        $user->update(['is_active' => false]);
        return back()->with('success', 'CA access revoked.');
    }
}
