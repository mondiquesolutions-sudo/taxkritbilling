<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffController extends Controller
{
    public function index()
    {
        $business = auth()->user()->business;
        $staffList = User::where('business_id', $business->id)
            ->where('role', '!=', 'superadmin')
            ->orderByDesc('created_at')
            ->get();

        return view('staff.index', compact('staffList', 'business'));
    }

    public function store(Request $request)
    {
        $business = auth()->user()->business;
        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'email'        => 'required|email|unique:users,email',
            'mobile'       => 'nullable|string|max:15',
            'role'         => 'required|in:staff,manager,ca',
            'joining_date' => 'nullable|date',
            'salary'       => 'nullable|numeric|min:0',
            'status'       => 'required|in:active,inactive',
        ]);

        $dbRole = match($data['role']) {
            'manager' => 'inventory_manager',
            'ca'      => 'accountant',
            default   => 'sales_executive',
        };

        User::create([
            'business_id'      => $business->id,
            'name'             => $data['name'],
            'email'            => $data['email'],
            'phone'            => $data['mobile'] ?? null,
            'password'         => Hash::make('TaxKrit@123'),
            'role'             => $dbRole,
            'is_active'        => ($data['status'] === 'active'),
            'permissions_json' => [
                'display_role' => $data['role'],
                'salary'       => $data['salary'] ?? null,
                'joining_date' => $data['joining_date'] ?? null,
            ],
        ]);

        return back()->with('success', 'Staff member added successfully. Default password: TaxKrit@123');
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'name'   => 'required|string|max:100',
            'mobile' => 'nullable|string|max:15',
            'role'   => 'required|in:staff,manager,ca',
            'status' => 'required|in:active,inactive',
            'salary' => 'nullable|numeric|min:0',
        ]);

        $dbRole = match($request->role) {
            'manager' => 'inventory_manager',
            'ca'      => 'accountant',
            default   => 'sales_executive',
        };

        $permissions = $user->permissions_json ?? [];
        $permissions['display_role'] = $request->role;
        if ($request->has('salary')) $permissions['salary'] = $request->salary;
        if ($request->has('joining_date')) $permissions['joining_date'] = $request->joining_date;

        $user->update([
            'name'             => $request->name,
            'phone'            => $request->mobile,
            'role'             => $dbRole,
            'is_active'        => ($request->status === 'active'),
            'permissions_json' => $permissions,
        ]);

        return back()->with('success', 'Staff member updated.');
    }

    public function destroy(User $user)
    {
        $user->update(['is_active' => false]);
        return back()->with('success', 'Staff member deactivated.');
    }
}
