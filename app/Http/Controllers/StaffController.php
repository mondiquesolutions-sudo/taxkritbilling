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
        $user = $request->user('sanctum') ?: $request->user();
        $business = $user?->getOrResolveBusiness() ?? $user?->business;
        abort_if(!$business, 403, 'No authorized business account linked.');

        $data = $request->validate([
            'name'         => 'required|string|max:100',
            'email'        => 'required|email|unique:users,email',
            'mobile'       => 'nullable|string|max:15',
            'role'         => 'required|in:staff,manager,ca',
            'joining_date' => 'nullable|date',
            'salary'       => 'nullable|numeric|min:0',
            'status'       => 'required|in:active,inactive',
            'designation'  => 'nullable|string|max:100',
            'department'   => 'nullable|string|max:100',
            'pan_number'   => 'nullable|string|max:20',
            'uan_number'   => 'nullable|string|max:30',
            'bank_account' => 'nullable|string|max:50',
        ]);

        $dbRole = match($data['role']) {
            'manager' => 'inventory_manager',
            'ca'      => 'accountant',
            default   => 'sales_executive',
        };

        $staff = User::create([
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
                'designation'  => $data['designation'] ?? null,
                'department'   => $data['department'] ?? null,
                'pan_number'   => !empty($data['pan_number']) ? strtoupper($data['pan_number']) : null,
                'uan_number'   => $data['uan_number'] ?? null,
                'bank_account' => $data['bank_account'] ?? null,
            ],
        ]);

        return $request->expectsJson()
            ? response()->json([
                'status'  => 'success',
                'message' => 'Staff member added successfully. Default password: TaxKrit@123',
                'staff'   => $staff,
            ])
            : back()->with('success', 'Staff member added successfully. Default password: TaxKrit@123');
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
